<?php

namespace Leantime\Domain\Customfields\Models;

class CustomField
{
    public int $id;
    public string $name;
    public string $label;
    public ?string $description;
    public string $field_type;
    public bool $required;
    public int $sort_order;
    public ?array $options;
    public ?string $default_value;
    public ?string $placeholder;
    public ?array $validation_rules;
    public string $entity_type;
    public int $created_by;
    public string $created_at;
    public string $updated_at;
    public string $status;
    public ?string $value; // For when fetching with values

    public function __construct($data = [])
    {
        foreach ($data as $key => $value) {
            if (property_exists($this, $key)) {
                if ($key === 'options' || $key === 'validation_rules') {
                    $this->$key = $value ? json_decode($value, true) : null;
                } elseif ($key === 'required') {
                    $this->$key = (bool)$value;
                } else {
                    $this->$key = $value;
                }
            }
        }
    }
}
