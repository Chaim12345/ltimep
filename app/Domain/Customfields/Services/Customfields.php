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

    /**
     * Add an existing field to an entity
     */
    public function addFieldToEntity(string $entityType, int $entityId, int $fieldId, $defaultValue = ''): bool
    {
        try {
            // Check if field already exists for this entity
            $checkSql = "SELECT id FROM zp_custom_field_values 
                        WHERE field_id = :field_id 
                        AND entity_id = :entity_id 
                        AND entity_type = :entity_type";
            
            $checkStmn = $this->db->database->prepare($checkSql);
            $checkStmn->bindValue(':field_id', $fieldId, PDO::PARAM_INT);
            $checkStmn->bindValue(':entity_id', $entityId, PDO::PARAM_INT);
            $checkStmn->bindValue(':entity_type', $entityType, PDO::PARAM_STR);
            $checkStmn->execute();
            
            if ($checkStmn->fetch()) {
                return false; // Field already exists
            }
            
            // Insert new field value
            $sql = "INSERT INTO zp_custom_field_values 
                   (field_id, entity_id, entity_type, value, created_at, updated_at)
                   VALUES (:field_id, :entity_id, :entity_type, :value, NOW(), NOW())";
            
            $stmn = $this->db->database->prepare($sql);
            $stmn->bindValue(':field_id', $fieldId, PDO::PARAM_INT);
            $stmn->bindValue(':entity_id', $entityId, PDO::PARAM_INT);
            $stmn->bindValue(':entity_type', $entityType, PDO::PARAM_STR);
            $stmn->bindValue(':value', $defaultValue);
            $stmn->execute();
            
            return true;
        } catch (\Exception $e) {
            error_log("Error adding field to entity: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Remove a field from an entity
     */
    public function removeFieldFromEntity(string $entityType, int $entityId, int $fieldId): bool
    {
        try {
            $sql = "DELETE FROM zp_custom_field_values 
                   WHERE field_id = :field_id 
                   AND entity_id = :entity_id 
                   AND entity_type = :entity_type";
            
            $stmn = $this->db->database->prepare($sql);
            $stmn->bindValue(':field_id', $fieldId, PDO::PARAM_INT);
            $stmn->bindValue(':entity_id', $entityId, PDO::PARAM_INT);
            $stmn->bindValue(':entity_type', $entityType, PDO::PARAM_STR);
            $stmn->execute();
            
            return true;
        } catch (\Exception $e) {
            error_log("Error removing field from entity: " . $e->getMessage());
            return false;
        }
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

    /**
     * Get all custom fields for management interface
     */
    public function getAllFields(string $status = 'active'): array
    {
        $sql = "SELECT * FROM zp_custom_fields 
                WHERE status = :status
                ORDER BY entity_type ASC, sort_order ASC, label ASC";

        $stmn = $this->db->database->prepare($sql);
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

    /**
     * Update field definition
     */
    public function updateField(int $fieldId, array $data): bool
    {
        try {
            $sql = "UPDATE zp_custom_fields 
                   SET label = :label, description = :description, field_type = :field_type, 
                       required = :required, sort_order = :sort_order, status = :status,
                       options = :options, default_value = :default_value, placeholder = :placeholder,
                       validation_rules = :validation_rules, updated_at = NOW()
                   WHERE id = :id";

            $stmn = $this->db->database->prepare($sql);
            $stmn->bindValue(':id', $fieldId, PDO::PARAM_INT);
            $stmn->bindValue(':label', $data['label']);
            $stmn->bindValue(':description', $data['description'] ?? null);
            $stmn->bindValue(':field_type', $data['field_type']);
            $stmn->bindValue(':required', $data['required'] ?? 0, PDO::PARAM_INT);
            $stmn->bindValue(':sort_order', $data['sort_order'] ?? 0, PDO::PARAM_INT);
            $stmn->bindValue(':status', $data['status'] ?? 'active');
            $stmn->bindValue(':options', isset($data['options']) ? json_encode($data['options']) : null);
            $stmn->bindValue(':default_value', $data['default_value'] ?? null);
            $stmn->bindValue(':placeholder', $data['placeholder'] ?? null);
            $stmn->bindValue(':validation_rules', isset($data['validation_rules']) ? json_encode($data['validation_rules']) : null);
            $stmn->execute();

            return true;
        } catch (\Exception $e) {
            error_log("Error updating field: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Delete field and all its values
     */
    public function deleteField(int $fieldId): bool
    {
        try {
            // First delete all values for this field
            $deleteValuesSql = "DELETE FROM zp_custom_field_values WHERE field_id = :field_id";
            $deleteValuesStmn = $this->db->database->prepare($deleteValuesSql);
            $deleteValuesStmn->bindValue(':field_id', $fieldId, PDO::PARAM_INT);
            $deleteValuesStmn->execute();

            // Then delete the field definition
            $deleteFieldSql = "DELETE FROM zp_custom_fields WHERE id = :id";
            $deleteFieldStmn = $this->db->database->prepare($deleteFieldSql);
            $deleteFieldStmn->bindValue(':id', $fieldId, PDO::PARAM_INT);
            $deleteFieldStmn->execute();

            return true;
        } catch (\Exception $e) {
            error_log("Error deleting field: " . $e->getMessage());
            return false;
        }
    }
}