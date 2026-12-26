<?php

namespace Modules\Prescription\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;

#[Fillable(['section', 'name', 'name_bn', 'ordering'])]
class PrescriptionOption extends BaseModel
{
    private const SECTIONS = [
        'chief_complaints' => 'Chief Complaint',
        'history' => 'History',
        'examination' => 'On Examination (O/E)',
        'diagnosis' => 'Diagnosis',
        'advice' => 'Advice',
        'follow_up_notes' => 'Follow-Up',
        'medicine_unit' => 'Medicine Unit',
        'medicine_instruction' => 'Medicine Instruction',
    ];

    protected string $crudPermission = 'prescription-options';

    protected $attributes = ['ordering' => 0];

    protected array $exposed = ['id', 'section', 'name', 'name_bn', 'ordering', 'created_at'];

    protected array $searchable = ['name', 'name_bn'];

    protected array $containsSearch = ['name', 'name_bn'];

    protected array $filterable = ['section' => self::SECTIONS];

    protected array $selectorFilters = ['section'];

    protected array $sortable = ['ordering', 'name', 'id'];

    protected string $defaultSort = 'ordering';

    protected function casts(): array
    {
        return ['ordering' => 'integer'];
    }

    public static function sections(): array
    {
        return self::SECTIONS;
    }
}
