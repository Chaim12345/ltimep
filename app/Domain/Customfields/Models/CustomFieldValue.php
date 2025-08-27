<?php

namespace Leantime\Domain\Customfields\Models;

class CustomFieldValue
{
    public int $id;
    public int $field_id;
    public int $entity_id;
    public string $entity_type;
    public ?string $value;
    public string $created_at;
    public string $updated_at;

    public function __construct($data = [])
    {
        foreach ($data as $key => $value) {
            if (property_exists($this, $key)) {
                $this->$key = $value;
            }
        }
    }
}