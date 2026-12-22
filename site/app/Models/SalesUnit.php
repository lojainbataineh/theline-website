<?php

namespace App\Models;

use App\Enums\SalesUnitKind;
use Database\Factories\SalesUnitFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * A table or street spot with its own QR link (?table=<code>&source=qr). Created by Baianati, as on the platform.
 */
class SalesUnit extends Model
{
    /** @use HasFactory<SalesUnitFactory> */
    use HasFactory;

    protected $fillable = ['kind', 'number', 'code', 'match_key', 'name', 'active'];

    protected function casts(): array
    {
        return [
            'kind' => SalesUnitKind::class,
            'number' => 'integer',
            'active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (SalesUnit $unit): void {
            // The code and name follow the kind and number, so an edit in the admin moves the QR link with them
            if ($unit->code === null || $unit->isDirty(['kind', 'number'])) {
                $unit->code = $unit->kind->code($unit->number);
                $unit->name = $unit->kind->unitName($unit->number);
            }

            $unit->match_key = self::matchKey($unit->code);
        });
    }

    /**
     * The code, name and match key of a unit, for code that saves without model events (seeders).
     *
     * @return array{code: string, name: string, match_key: string}
     */
    public static function identity(SalesUnitKind $kind, int $number): array
    {
        $code = $kind->code($number);

        return ['code' => $code, 'name' => $kind->unitName($number), 'match_key' => self::matchKey($code)];
    }

    /**
     * Links in the wild spell the same table differently ("TABLE 7", "table-7", "Table_7"): all match "table7".
     */
    public static function matchKey(string $code): string
    {
        return (string) preg_replace('/[^a-z0-9]+/', '', mb_strtolower($code));
    }

    /**
     * The active unit for a ?table= value. A bare number ("7") is read as that table.
     */
    public static function findByCode(?string $code): ?self
    {
        $key = self::matchKey((string) $code);

        if ($key === '') {
            return null;
        }

        if (ctype_digit($key)) {
            $key = self::matchKey(SalesUnitKind::Table->code((int) $key));
        }

        return self::where('match_key', $key)->where('active', true)->first();
    }

    public function isTable(): bool
    {
        return $this->kind->isTable();
    }

    public function isStreet(): bool
    {
        return $this->kind === SalesUnitKind::Street;
    }

    /**
     * Shown to the customer: the unit name the team sees on its orders, for example "طاولة 7 (#7)" / "Table 7 (#7)".
     */
    public function label(?string $locale = null): string
    {
        return match ($this->kind) {
            SalesUnitKind::Table => __('shop.table', [], $locale).' '.$this->number.' (#'.$this->number.')',
            SalesUnitKind::Street => __('shop.street_unit', [], $locale).' · '.$this->number,
        };
    }

    /**
     * The link printed on this unit's QR code, in the platform's format.
     */
    public function qrUrl(): string
    {
        return rtrim(url('/'), '/').'/?'.http_build_query(['table' => $this->code, 'source' => 'qr']);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    public function waiterCalls(): HasMany
    {
        return $this->hasMany(WaiterCall::class);
    }
}
