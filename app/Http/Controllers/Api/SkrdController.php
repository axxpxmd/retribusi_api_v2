<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\SkrdDetailResource;
use App\Http\Resources\SkrdResource;
use App\Models\TmJenisPendapatan;
use App\Models\TmOpd;
use App\Models\TmTransaksiOpd;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\Response;

class SkrdController extends Controller
{
    private const int DEFAULT_DAYS_RANGE = 30;

    private const int DEFAULT_PER_PAGE = 25;

    private const int MAX_PER_PAGE = 100;

    /**
     * Display a paginated listing of SKRD (unpaid transactions) for the OPD resolved from the API-Key header.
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
            'tgl_awal' => ['nullable', 'date_format:Y-m-d'],
            'tgl_akhir' => ['nullable', 'date_format:Y-m-d', Rule::when($request->filled('tgl_awal'), ['after_or_equal:tgl_awal'])],
            'no_skrd' => ['nullable', 'string', 'max:50'],
            'status_ttd' => ['nullable', 'string', Rule::in(['all', '0', '1', '2'])],
            'search' => ['nullable', 'string', 'max:100'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:'.self::MAX_PER_PAGE],
            'page' => ['nullable', 'integer', 'min:1'],
            'sort_by' => ['nullable', 'string', Rule::in([
                'no_skrd',
                'no_bayar',
                'nm_wajib_pajak',
                'jenis_pendapatan',
                'tgl_skrd_awal',
                'jumlah_bayar',
                'status_ttd',
            ])],
            'sort_dir' => ['nullable', 'string', Rule::in(['asc', 'desc'])],
        ]);

        $defaultEndDate = now()->toDateString();
        $defaultStartDate = now()->subDays(self::DEFAULT_DAYS_RANGE)->toDateString();

        $startDate = $validated['tgl_awal'] ?? null;
        $endDate = $validated['tgl_akhir'] ?? null;

        if ($startDate === null && $endDate === null) {
            $startDate = $defaultStartDate;
            $endDate = $defaultEndDate;
        }

        $noSkrd = isset($validated['no_skrd']) ? trim($validated['no_skrd']) : null;
        if ($noSkrd === '') {
            $noSkrd = null;
        }

        $statusTtd = $validated['status_ttd'] ?? 'all';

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
                'tmtransaksi_opd.uraian_retribusi',
                'tmtransaksi_opd.no_skrd',
                'tmtransaksi_opd.no_bayar',
                'tmtransaksi_opd.nm_wajib_pajak',
                'tmtransaksi_opd.tgl_skrd_awal',
                'tmtransaksi_opd.tgl_skrd_akhir',
                'tmtransaksi_opd.jumlah_bayar',
                'tmtransaksi_opd.denda',
                'tmtransaksi_opd.total_bayar',
                'tmtransaksi_opd.status_ttd',
                'tmtransaksi_opd.status_bayar',
            ])
            ->with([
                'jenisPendapatan:id,jenis_pendapatan',
                'opd:id,n_opd,initial',
            ])
            ->where('tmtransaksi_opd.id_opd', $opd->id)
            ->where('tmtransaksi_opd.status_bayar', 0);

        if ($startDate !== null && $endDate !== null) {
            $query->whereBetween('tmtransaksi_opd.tgl_skrd_awal', [
                Carbon::parse($startDate)->startOfDay()->toDateTimeString(),
                Carbon::parse($endDate)->endOfDay()->toDateTimeString(),
            ]);
        } elseif ($startDate !== null) {
            $query->where('tmtransaksi_opd.tgl_skrd_awal', '>=', Carbon::parse($startDate)->startOfDay()->toDateTimeString());
        } elseif ($endDate !== null) {
            $query->where('tmtransaksi_opd.tgl_skrd_awal', '<=', Carbon::parse($endDate)->endOfDay()->toDateTimeString());
        }

        if ($noSkrd !== null) {
            $query->where('tmtransaksi_opd.no_skrd', 'like', "%{$noSkrd}%");
        }

        if ($statusTtd !== 'all') {
            $query->where('tmtransaksi_opd.status_ttd', $statusTtd);
        }

        if ($search !== null) {
            $query->where(function (Builder $builder) use ($search): void {
                $builder->where('tmtransaksi_opd.no_skrd', 'like', "%{$search}%")
                    ->orWhere('tmtransaksi_opd.no_bayar', 'like', "%{$search}%")
                    ->orWhere('tmtransaksi_opd.nm_wajib_pajak', 'like', "%{$search}%")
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
                'jumlah_bayar' => $query->orderByRaw("CAST(tmtransaksi_opd.jumlah_bayar AS DECIMAL(15, 0)) {$sortDir}"),
                default => $query->orderBy("tmtransaksi_opd.{$sortBy}", $sortDir),
            };
        }

        $skrds = $query
            ->orderByDesc('tmtransaksi_opd.id')
            ->paginate($perPage);

        return response()->json([
            'status' => true,
            'message' => 'Data SKRD berhasil diambil.',
            'opd' => [
                'id' => $opd->id,
                'n_opd' => $opd->n_opd,
                'initial' => $opd->initial,
            ],
            'filters' => [
                'tgl_awal' => $startDate,
                'tgl_akhir' => $endDate,
                'no_skrd' => $noSkrd,
                'status_ttd' => $statusTtd,
                'search' => $search,
            ],
            'data' => SkrdResource::collection($skrds->getCollection()),
            'meta' => [
                'current_page' => $skrds->currentPage(),
                'per_page' => $skrds->perPage(),
                'total' => $skrds->total(),
                'last_page' => $skrds->lastPage(),
                'from' => $skrds->firstItem(),
                'to' => $skrds->lastItem(),
            ],
        ]);
    }

    /**
     * Display the specified SKRD detail scoped to the OPD resolved from the API-Key header.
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

        $skrd = TmTransaksiOpd::query()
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
                'nomor_va_bjb',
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
            ->where('status_bayar', 0)
            ->first();

        if (! $skrd) {
            return response()->json([
                'status' => false,
                'message' => 'Data SKRD tidak ditemukan.',
            ], Response::HTTP_NOT_FOUND);
        }

        return response()->json([
            'status' => true,
            'message' => 'Detail SKRD berhasil diambil.',
            'opd' => [
                'id' => $opd->id,
                'n_opd' => $opd->n_opd,
                'initial' => $opd->initial,
            ],
            'data' => new SkrdDetailResource($skrd),
        ]);
    }
}
