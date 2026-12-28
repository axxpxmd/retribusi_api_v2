<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\StsDetailResource;
use App\Http\Resources\StsResource;
use App\Models\TmJenisPendapatan;
use App\Models\TmOpd;
use App\Models\TmTransaksiOpd;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class StsController extends Controller
{
    private const int DEFAULT_PER_PAGE = 25;

    private const int MAX_PER_PAGE = 100;

    /**
     * Display a paginated listing of STS (paid transactions) for the OPD resolved from the API-Key header.
     */
    public function index(Request $request): JsonResponse
    {
        $opd = $request->attributes->get('opd');

        if (! $opd instanceof TmOpd) {
            return response()->json([
                'status' => false,
                'message' => 'OPD untuk API-Key ini tidak ditemukan.',
            ], Response::HTTP_FORBIDDEN);
        }

        $validated = $request->validate([
            'tgl_bayar_awal' => ['nullable', 'date_format:Y-m-d'],
            'tgl_bayar_akhir' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('tgl_bayar_awal'), ['after_or_equal:tgl_bayar_awal'])],
            'no_skrd' => ['nullable', 'string', 'max:50'],
            'no_bayar' => ['nullable', 'string', 'max:50'],
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:'.self::MAX_PER_PAGE],
            'page' => ['nullable', 'integer', 'min:1'],
            'sort_by' => ['nullable', 'string', Rule::in([
                'no_skrd',
                'no_bayar',
                'nm_wajib_pajak',
                'jenis_pendapatan',
                'ntb',
                'tgl_bayar',
                'tgl_skrd_awal',
                'total_bayar',
            ])],
            'sort_dir' => ['nullable', 'string', Rule::in(['asc', 'desc'])],
        ]);

        $today = now()->toDateString();

        $startDate = $validated['tgl_bayar_awal'] ?? null;
        $endDate = $validated['tgl_bayar_akhir'] ?? null;

        if ($startDate === null && $endDate === null) {
            $startDate = $today;
            $endDate = $today;
        }

        $noSkrd = isset($validated['no_skrd']) ? trim($validated['no_skrd']) : null;
        if ($noSkrd === '') {
            $noSkrd = null;
        }

        $noBayar = isset($validated['no_bayar']) ? trim($validated['no_bayar']) : null;
        if ($noBayar === '') {
            $noBayar = null;
        }

        $search = isset($validated['search']) ? trim($validated['search']) : null;
        if ($search === '') {
            $search = null;
        }

        $perPage = (int) ($validated['per_page'] ?? self::DEFAULT_PER_PAGE);
        $sortBy = $validated['sort_by'] ?? null;
        $sortDir = $validated['sort_dir'] ?? 'desc';

        $query = TmTransaksiOpd::query()
            ->select([
                'tmtransaksi_opd.id',
                'tmtransaksi_opd.id_opd',
                'tmtransaksi_opd.id_jenis_pendapatan',
                'tmtransaksi_opd.rincian_jenis_pendapatan',
                'tmtransaksi_opd.no_skrd',
                'tmtransaksi_opd.no_bayar',
                'tmtransaksi_opd.nm_wajib_pajak',
                'tmtransaksi_opd.ntb',
                'tmtransaksi_opd.tgl_bayar',
                'tmtransaksi_opd.tgl_skrd_awal',
                'tmtransaksi_opd.total_bayar',
                'tmtransaksi_opd.total_bayar_bjb',
                'tmtransaksi_opd.status_bayar',
                'tmtransaksi_opd.status_ttd',
            ])
            ->with([
                'jenisPendapatan:id,jenis_pendapatan',
            ])
            ->where('tmtransaksi_opd.id_opd', $opd->id)
            ->where('tmtransaksi_opd.status_bayar', 1)
            ->where('tmtransaksi_opd.status_ttd', '1');

        $this->applyDateFilter($query, $startDate, $endDate);

        if ($noSkrd !== null) {
            $query->where('tmtransaksi_opd.no_skrd', 'like', "%{$noSkrd}%");
        }

        if ($noBayar !== null) {
            $query->where('tmtransaksi_opd.no_bayar', 'like', "%{$noBayar}%");
        }

        if ($search !== null) {
            $query->where(function (Builder $builder) use ($search): void {
                $builder->where('tmtransaksi_opd.no_skrd', 'like', "%{$search}%")
                    ->orWhere('tmtransaksi_opd.no_bayar', 'like', "%{$search}%")
                    ->orWhere('tmtransaksi_opd.nm_wajib_pajak', 'like', "%{$search}%")
                    ->orWhere('tmtransaksi_opd.nomor_va_bjb', 'like', "%{$search}%")
                    ->orWhere('tmtransaksi_opd.ntb', 'like', "%{$search}%")
                    ->orWhere('tmtransaksi_opd.rincian_jenis_pendapatan', 'like', "%{$search}%")
                    ->orWhere('tmtransaksi_opd.uraian_retribusi', 'like', "%{$search}%")
                    ->orWhereHas('jenisPendapatan', function (Builder $jenisQuery) use ($search): void {
                        $jenisQuery->where('jenis_pendapatan', 'like', "%{$search}%");
                    });
            });
        }

        if ($sortBy !== null) {
            match ($sortBy) {
                'jenis_pendapatan' => $query->orderBy(
                    TmJenisPendapatan::query()
                        ->select('jenis_pendapatan')
                        ->whereColumn('tmjenis_pendapatan.id', 'tmtransaksi_opd.id_jenis_pendapatan')
                        ->limit(1),
                    $sortDir,
                ),
                'total_bayar' => $query->orderByRaw("CAST(COALESCE(NULLIF(tmtransaksi_opd.total_bayar_bjb, '0'), tmtransaksi_opd.total_bayar, 0) AS DECIMAL(15, 0)) {$sortDir}"),
                default => $query->orderBy("tmtransaksi_opd.{$sortBy}", $sortDir),
            };
        }

        $items = $query
            ->orderByDesc('tmtransaksi_opd.id')
            ->paginate($perPage);

        return response()->json([
            'status' => true,
            'message' => 'Data STS berhasil diambil.',
            'opd' => [
                'id' => $opd->id,
                'n_opd' => $opd->n_opd,
                'initial' => $opd->initial,
            ],
            'filters' => [
                'tgl_bayar_awal' => $startDate,
                'tgl_bayar_akhir' => $endDate,
                'no_skrd' => $noSkrd,
                'no_bayar' => $noBayar,
                'search' => $search,
            ],
            'data' => StsResource::collection($items->getCollection()),
            'meta' => [
                'current_page' => $items->currentPage(),
                'per_page' => $items->perPage(),
                'total' => $items->total(),
                'last_page' => $items->lastPage(),
                'from' => $items->firstItem(),
                'to' => $items->lastItem(),
            ],
        ]);
    }

    /**
     * Display the specified STS (paid transaction) detail scoped to the OPD resolved from the API-Key header.
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $opd = $request->attributes->get('opd');

        if (! $opd instanceof TmOpd) {
            return response()->json([
                'status' => false,
                'message' => 'OPD untuk API-Key ini tidak ditemukan.',
            ], Response::HTTP_FORBIDDEN);
        }

        $sts = TmTransaksiOpd::query()
            ->select([
                'id',
                'id_opd',
                'id_jenis_pendapatan',
                'id_rincian_jenis_pendapatan',
                'rincian_jenis_pendapatan',
                'tgl_ttd',
                'nm_ttd',
                'nip_ttd',
                'nmr_daftar',
                'nm_wajib_pajak',
                'email',
                'no_telp',
                'alamat_wp',
                'lokasi',
                'kecamatan_id',
                'kelurahan_id',
                'uraian_retribusi',
                'no_skrd',
                'no_bayar',
                'jumlah_bayar',
                'denda',
                'diskon',
                'total_bayar',
                'total_bayar_bjb',
                'nomor_va_bjb',
                'chanel_bayar',
                'ntb',
                'tgl_bayar',
                'status_ttd',
                'status_bayar',
                'tgl_skrd_awal',
                'tgl_skrd_akhir',
                'tgl_strd_akhir',
                'created_by',
                'updated_by',
                'created_at',
                'updated_at',
            ])
            ->with([
                'jenisPendapatan:id,jenis_pendapatan',
                'rincianJenisPendapatan:id,rincian_pendapatan',
                'kecamatan:id,n_kecamatan',
                'kelurahan:id,n_kelurahan',
            ])
            ->where('id', $id)
            ->where('id_opd', $opd->id)
            ->where('status_bayar', 1)
            ->where('status_ttd', '1')
            ->first();

        if (! $sts) {
            return response()->json([
                'status' => false,
                'message' => 'Data STS tidak ditemukan.',
            ], Response::HTTP_NOT_FOUND);
        }

        return response()->json([
            'status' => true,
            'message' => 'Detail STS berhasil diambil.',
            'opd' => [
                'id' => $opd->id,
                'n_opd' => $opd->n_opd,
                'initial' => $opd->initial,
            ],
            'data' => new StsDetailResource($sts),
        ]);
    }

    /**
     * Apply date range filtering strictly on tgl_bayar.
     *
     * @param  Builder<TmTransaksiOpd>  $query
     */
    private function applyDateFilter(Builder $query, ?string $startDate, ?string $endDate): void
    {
        $startStr = $startDate !== null ? Carbon::parse($startDate)->startOfDay()->toDateTimeString() : null;
        $endStr = $endDate !== null ? Carbon::parse($endDate)->endOfDay()->toDateTimeString() : null;

        $this->applyColumnBounds($query, 'tmtransaksi_opd.tgl_bayar', $startStr, $endStr);
    }

    /**
     * Apply lower and/or upper bounds to a date or datetime column.
     *
     * @param  Builder<TmTransaksiOpd>  $query
     */
    private function applyColumnBounds(Builder $query, string $column, ?string $startStr, ?string $endStr): void
    {
        if ($startStr !== null && $endStr !== null) {
            $query->whereBetween($column, [$startStr, $endStr]);
        } elseif ($startStr !== null) {
            $query->where($column, '>=', $startStr);
        } elseif ($endStr !== null) {
            $query->where($column, '<=', $endStr);
        }
    }
}
