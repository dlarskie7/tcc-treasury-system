<?php
declare(strict_types=1);

namespace App\Models;

/** The fee catalog (Tuition, Miscellaneous, Laboratory …) with default amounts. */
final class FeeType extends Model
{
    public const CATEGORIES = ['Tuition', 'Miscellaneous', 'Laboratory', 'Other'];

    protected string $table = 'fee_types';
    protected string $primaryKey = 'fee_id';
    protected array $fillable = ['fee_code', 'fee_name', 'category', 'default_amount', 'is_active'];

    public function allWithUsage(): array
    {
        return $this->fetchAll(
            "SELECT f.*,
               (SELECT COUNT(*) FROM charges c WHERE c.fee_id = f.fee_id) + (SELECT COUNT(*) FROM payments p WHERE p.fee_id = f.fee_id) AS usage_count
             FROM fee_types f ORDER BY FIELD(f.category, 'Tuition','Miscellaneous','Laboratory','Other'), f.fee_name"
        );
    }

    public function active(): array
    {
        return $this->fetchAll("SELECT * FROM fee_types WHERE is_active = 1 ORDER BY FIELD(category, 'Tuition','Miscellaneous','Laboratory','Other'), fee_name");
    }

    public function codeTaken(string $code, int $exceptId = 0): bool
    {
        return (bool) $this->scalar("SELECT COUNT(*) FROM fee_types WHERE fee_code = ? AND fee_id <> ?", [$code, $exceptId]);
    }

    public function isUsed(int $id): bool
    {
        return (bool) $this->scalar("SELECT (SELECT COUNT(*) FROM charges WHERE fee_id = ?) + (SELECT COUNT(*) FROM payments WHERE fee_id = ?)", [$id, $id]);
    }
}
