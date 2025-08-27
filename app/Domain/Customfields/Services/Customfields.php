<?php

namespace Leantime\Domain\Customfields\Services;

use Leantime\Core\Db\Db;
use Leantime\Domain\Customfields\Models\CustomField;
use Leantime\Domain\Customfields\Models\CustomFieldValue;
use PDO;

class Customfields
{
    private Db $db;

    public function __construct(Db $db)
    {
        $this->db = $db;
    }

    public function getFieldsByEntityType(string $entityType, string $status = 'active'): array
    {
        $sql = "SELECT * FROM zp_custom_fields 
                WHERE entity_type = :entity_type AND status = :status
                ORDER BY sort_order ASC, label ASC";

        $stmn = $this->db->database->prepare($sql);
        $stmn->bindValue(':entity_type', $entityType, PDO::PARAM_STR);
        $stmn->bindValue(':status', $status, PDO::PARAM_STR);
        $stmn->execute();

        $results = $stmn->fetchAll();
        $stmn->closeCursor();

        $fields = [];
        foreach ($results as $row) {
            $fields[] = new CustomField($row);
        }

        return $fields;
    }

    public function getFieldsByEntity(string $entityType, int $entityId): array
    {
        $sql = "SELECT cf.*, cfv.value 
                FROM zp_custom_fields cf
                INNER JOIN zp_custom_field_values cfv 
                    ON cf.id = cfv.field_id 
                WHERE cfv.entity_id = :entity_id 
                    AND cfv.entity_type = :entity_type
                    AND cf.entity_type = :entity_type_cf 
                    AND cf.status = 'active'
                ORDER BY cf.sort_order ASC, cf.label ASC";

        $stmn = $this->db->database->prepare($sql);
        $stmn->bindValue(':entity_id', $entityId, PDO::PARAM_INT);
        $stmn->bindValue(':entity_type', $entityType, PDO::PARAM_STR);
        $stmn->bindValue(':entity_type_cf', $entityType, PDO::PARAM_STR);
        $stmn->execute();

        $results = $stmn->fetchAll();
        $stmn->closeCursor();

        return $results;
    }

    public function getAvailableFieldsForEntity(string $entityType, int $entityId): array
    {
        // Get all fields for this entity type
        $allFields = $this->getFieldsByEntityType($entityType);
        
        // Get fields already assigned to this entity
        $assignedFieldIds = [];
        $assignedFields = $this->getFieldsByEntity($entityType, $entityId);
        foreach ($assignedFields as $field) {
            $assignedFieldIds[] = $field['id'];
        }
        
        // Return fields not yet assigned
        $availableFields = [];
        foreach ($allFields as $field) {
            if (!in_array($field->id, $assignedFieldIds)) {
                $availableFields[] = $field;
            }
        }
        
        return $availableFields;
    }

    public function getFieldValues(string $entityType, int $entityId): array
    {
        $sql = "SELECT cfv.field_id, cfv.value
                FROM zp_custom_field_values cfv
                WHERE cfv.entity_type = :entity_type AND cfv.entity_id = :entity_id";

        $stmn = $this->db->database->prepare($sql);
        $stmn->bindValue(':entity_type', $entityType, PDO::PARAM_STR);
        $stmn->bindValue(':entity_id', $entityId, PDO::PARAM_INT);
        $stmn->execute();

        $results = $stmn->fetchAll(PDO::FETCH_KEY_PAIR);
        $stmn->closeCursor();

        return $results;
    }

    public function saveFieldValues($entityType, $entityId, $values)
    {
        foreach ($values as $fieldId => $value) {
            // Skip empty values
            if ($value === '' || $value === null) {
                // Delete existing value if it's being set to empty
                $deleteSql = "DELETE FROM zp_custom_field_values 
                            WHERE field_id = :field_id 
                            AND entity_id = :entity_id 
                            AND entity_type = :entity_type";
                $deleteStmn = $this->db->database->prepare($deleteSql);
                $deleteStmn->bindValue(':field_id', $fieldId);
                $deleteStmn->bindValue(':entity_id', $entityId);
                $deleteStmn->bindValue(':entity_type', $entityType);
                $deleteStmn->execute();
                continue;
            }

            // Handle array values for checkbox
            if (is_array($value)) {
                $value = json_encode($value);
            }

            // Check if value exists
            $checkSql = "SELECT id FROM zp_custom_field_values 
                        WHERE field_id = :field_id 
                        AND entity_id = :entity_id 
                        AND entity_type = :entity_type";

            $checkStmn = $this->db->database->prepare($checkSql);
            $checkStmn->bindValue(':field_id', $fieldId);
            $checkStmn->bindValue(':entity_id', $entityId);
            $checkStmn->bindValue(':entity_type', $entityType);
            $checkStmn->execute();
            $exists = $checkStmn->fetch();

            if ($exists) {
                // Update existing value
                $sql = "UPDATE zp_custom_field_values 
                       SET value = :value, updated_at = NOW()
                       WHERE field_id = :field_id 
                       AND entity_id = :entity_id 
                       AND entity_type = :entity_type";
            } else {
                // Insert new value
                $sql = "INSERT INTO zp_custom_field_values 
                       (field_id, entity_id, entity_type, value, created_at, updated_at)
                       VALUES (:field_id, :entity_id, :entity_type, :value, NOW(), NOW())";
            }

            $stmn = $this->db->database->prepare($sql);
            $stmn->bindValue(':field_id', $fieldId);
            $stmn->bindValue(':entity_id', $entityId);
            $stmn->bindValue(':entity_type', $entityType);
            $stmn->bindValue(':value', $value);
            $stmn->execute();
        }
    }

    public function createField($data)
    {
        $sql = "INSERT INTO zp_custom_fields 
                (name, label, description, field_type, required, sort_order, entity_type, created_by, status, options, default_value, placeholder, validation_rules)
                VALUES (:name, :label, :description, :field_type, :required, :sort_order, :entity_type, :created_by, :status, :options, :default_value, :placeholder, :validation_rules)";

        $stmn = $this->db->database->prepare($sql);
        $stmn->bindValue(':name', $data['name']);
        $stmn->bindValue(':label', $data['label']);
        $stmn->bindValue(':description', $data['description'] ?? null);
        $stmn->bindValue(':field_type', $data['field_type']);
        $stmn->bindValue(':required', $data['required'] ?? 0, PDO::PARAM_INT);
        $stmn->bindValue(':sort_order', $data['sort_order'] ?? 0, PDO::PARAM_INT);
        $stmn->bindValue(':entity_type', $data['entity_type']);
        $stmn->bindValue(':created_by', $data['created_by'] ?? session('userdata.id'), PDO::PARAM_INT);
        $stmn->bindValue(':status', $data['status'] ?? 'active');
        $stmn->bindValue(':options', isset($data['options']) ? json_encode($data['options']) : null);
        $stmn->bindValue(':default_value', $data['default_value'] ?? null);
        $stmn->bindValue(':placeholder', $data['placeholder'] ?? null);
        $stmn->bindValue(':validation_rules', isset($data['validation_rules']) ? json_encode($data['validation_rules']) : null);
        $stmn->execute();

        return (int) $this->db->database->lastInsertId();
    }
}