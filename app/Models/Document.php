<?php

namespace App\Models;

use App\Support\BelongsToCompany;
use App\Support\DocumentCatalog;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Document extends Model
{
    use BelongsToCompany, HasFactory;

    public const STATUS_DRAFT = 'draft';
    public const STATUS_GENERATING = 'generating';
    public const STATUS_GENERATED = 'generated';
    public const STATUS_FAILED = 'failed';

    protected $fillable = [
        'company_id',
        'user_id',
        'doc_type',
        'title',
        'status',
        'intake',
        'generation',
        'generation_error',
        'generated_at',
    ];

    protected function casts(): array
    {
        return [
            'intake' => 'array',
            'generation' => 'array',
            'generated_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // ── Status checks ────────────────────────────────────────────────

    public function isGenerated(): bool
    {
        return $this->status === self::STATUS_GENERATED;
    }

    public function isFailed(): bool
    {
        return $this->status === self::STATUS_FAILED;
    }

    /** Draft (never run) or mid-generation. */
    public function isPending(): bool
    {
        return in_array($this->status, [self::STATUS_DRAFT, self::STATUS_GENERATING], true);
    }

    // ── Catalog helpers ──────────────────────────────────────────────

    public function typeName(): string
    {
        return DocumentCatalog::name($this->doc_type);
    }

    public function typeIcon(): string
    {
        return DocumentCatalog::icon($this->doc_type);
    }

    // ── Generation accessors ─────────────────────────────────────────

    public function documentTitle(): string
    {
        return $this->generation['document_title'] ?? $this->title;
    }

    public function summary(): ?string
    {
        return $this->generation['summary'] ?? null;
    }

    /** @return array<int, array<string, string>> */
    public function clauses(): array
    {
        return $this->generation['clauses'] ?? [];
    }

    /** @return array<int, array<string, string>> */
    public function riskFlags(): array
    {
        return $this->generation['risk_flags'] ?? [];
    }

    /** @return array<int, string> */
    public function assumptions(): array
    {
        return $this->generation['assumptions'] ?? [];
    }

    // ── Display helpers ──────────────────────────────────────────────

    /** @return array{0:string,1:string} label + Tailwind colour name */
    public function statusBadge(): array
    {
        return match ($this->status) {
            self::STATUS_GENERATED => ['Ready', 'emerald'],
            self::STATUS_GENERATING => ['Drafting…', 'amber'],
            self::STATUS_FAILED => ['Failed', 'rose'],
            default => ['Draft', 'slate'],
        };
    }

    /**
     * The highest-severity risk flag drives an overall risk badge.
     *
     * @return array{0:string,1:string} label + Tailwind colour name
     */
    public function riskLevel(): array
    {
        $severities = array_map(
            fn ($flag) => $flag['severity'] ?? 'low',
            $this->riskFlags(),
        );

        return match (true) {
            in_array('high', $severities, true) => ['High risk', 'rose'],
            in_array('medium', $severities, true) => ['Review advised', 'amber'],
            $severities !== [] => ['Minor notes', 'sky'],
            default => ['No flags', 'emerald'],
        };
    }
}
