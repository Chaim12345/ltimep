<?php
foreach ($__data as $var => $val) {
    $$var = $val; // necessary for blade refactor
}
$ticket = $tpl->get('ticket');
$remainingHours = $tpl->get('remainingHours');
$statusLabels = $tpl->get('statusLabels');
$ticketTypes = $tpl->get('ticketTypes');

?>
<input type="hidden" value="<?php $tpl->e($ticket->id); ?>" name="id" autocomplete="off" readonly/>

<div class="row">
    <div class="col-md-9">
        <div class="row marginBottom">
            <div class="col-md-12">

                <div class="form-group">
                    <input type="text" value="<?php $tpl->e($ticket->headline); ?>" name="headline" class="main-title-input" autocomplete="off" style="width:99%; margin-bottom:10px;" placeholder="<?= $tpl->__('input.placeholders.enter_title_of_todo')?>"/>
                </div>
                <!-- Status -->
                <div class="form-group tw-flex tw-w-3/5">
                    <label class="control-label tw-mx-m tw-w-[100px]"><?php echo $tpl->__('label.todo_status'); ?></label>
                    <div class="">
                        <select
                            id="status-select"
                            class=""
                            name="status"
                            data-placeholder="<?php echo isset($ticket->status) ? $statusLabels[$ticket->status]['name'] ?? '' : ''; ?>"
                        >
                            <?php foreach ($statusLabels as $key => $label) {?>
                                <option value="<?php echo $key; ?>"
                                    <?php if ($ticket->status == $key) {
                                        echo "selected='selected'";
                                    } ?>
                                ><?php echo $tpl->escape($label['name']); ?></option>
                            <?php } ?>
                        </select>
                    </div>
                </div>

                <!-- Priority -->
                <div class="form-group tw-flex tw-w-3/5">
                    <label class="control-label tw-mx-m tw-w-[100px]"><?php echo $tpl->__('label.priority'); ?></label>
                    <div class="">
                        <select id='priority' name='priority' class="">
                            <option value=""><?php echo $tpl->__('label.priority_not_defined'); ?></option>
                            <?php foreach ($tpl->get('priorities') as $priorityKey => $priorityValue) {
                                echo "<option value='".$priorityKey."' ";
                                if ($priorityKey == $ticket->priority) {
                                    echo "selected='selected'";
                                }
                                echo '>'.$priorityValue.'</option>';
                            } ?>
                        </select>
                    </div>
                </div>

                <!-- Effort -->
                <div class="form-group tw-flex tw-w-3/5">
                    <label class="control-label tw-mx-m tw-w-[100px]"><?php echo $tpl->__('label.effort'); ?></label>
                    <div class="">
                        <select id='storypoints' name='storypoints' class="">
                            <option value=""><?php echo $tpl->__('label.effort_not_defined'); ?></option>
                            <?php foreach ($tpl->get('efforts') as $effortKey => $effortValue) {
                                echo "<option value='".$effortKey."' ";
                                if ($effortKey == $ticket->storypoints) {
                                    echo "selected='selected'";
                                }
                                echo '>'.$effortValue.'</option>';
                            } ?>
                        </select>
                    </div>
                </div>

                <!-- Editor -->
                <div class="form-group tw-flex tw-w-3/5">
                    <label class="control-label tw-mx-m tw-w-[100px]"><?php echo $tpl->__('label.editor'); ?></label>
                    <div class="">

                        <select data-placeholder="<?php echo $tpl->__('label.filter_by_user'); ?>" style="width:175px;"
                                name="editorId" id="editorId" class="user-select tw-mr-sm">
                            <option value=""><?php echo $tpl->__('label.not_assigned_to_user'); ?></option>
                            <?php foreach ($tpl->get('users') as $userRow) { ?>
                                <?php echo "<option value='".$userRow['id']."'";

                                if ($ticket->editorId == $userRow['id']) {
                                    echo " selected='selected' ";
                                }

                                echo '>'.$tpl->escape($userRow['firstname'].' '.$userRow['lastname']).'</option>'; ?>

                            <?php } ?>
                        </select>&nbsp;
                    </div>
                    <div style="padding-top:6px;">
                        <?php if ($login::userIsAtLeast($roles::$editor)) {  ?>
                           <a href="javascript:void(0);" onclick="jQuery('#editorId').val(<?php echo session('userdata.id'); ?>).trigger('chosen:updated');"><?php echo $tpl->__('label.assign_to_me'); ?></a>
                        <?php } ?>
                    </div>
                </div>

                <!-- Due Date -->
                <div class="form-group tw-flex tw-w-3/5">
                    <label class="control-label tw-mx-m tw-w-[100px]"><?php echo $tpl->__('label.due_date'); ?></label>
                    <div class="">
                        <input type="text" class="dates" style="width:110px;" id="deadline" autocomplete="off"
                               value="<?= format($ticket->dateToFinish)->date(); ?>"
                               name="dateToFinish" placeholder="<?= $tpl->__('language.dateformat') ?>"/>

                        <input type="time" class="timepicker tw-mr-sm" style="width:120px;" id="dueTime" autocomplete="off"
                               value="<?= format($ticket->dateToFinish)->time24(); ?>"
                               name="timeToFinish"/>
                    </div>
                    <div style="padding-top:6px;">
                        <?php $tpl->dispatchTplEvent('afterDates', ['ticket' => $ticket]);
?>
                    </div>
                </div>

                <div class="form-group tw-flex tw-w-3/5">
                    <label class="control-label tw-mx-m tw-w-[100px]"><?php echo $tpl->__('label.tags'); ?></label>
                    <div class="">
                        <input type="text" value="<?php $tpl->e($ticket->tags); ?>" name="tags" id="tags" />
                    </div>
                </div>
                <br />

                <div class="form-group" id="descriptionEditor">
                    <textarea name="description" id="ticketDescription"
                              class="complexEditor"><?php echo $ticket->description !== null ? htmlentities($ticket->description) : ''; ?></textarea><br/>
                </div>
                <input type="hidden" name="acceptanceCriteria" value=""/>
                
                <!-- Custom Fields Section - Integrated Design -->
                <?php 
                // Custom Fields Section
                $customFieldsService = app()->make(\Leantime\Domain\Customfields\Services\Customfields::class);
                $entityFields = $customFieldsService->getFieldsByEntity('ticket', $ticket->id);
                $fieldValues = $customFieldsService->getFieldValues('ticket', $ticket->id);
                $availableFields = $customFieldsService->getAvailableFieldsForEntity('ticket', $ticket->id);

                // Integrated custom fields section that feels native to the app
                echo '<div class="custom-fields-integrated" style="margin-top: 25px; border-top: 1px solid #e2e8f0; padding-top: 20px;">';
                
                // Header with integrated design
                echo '<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">';
                echo '<div>';
                echo '<h4 style="margin: 0; color: #1a202c; font-size: 16px; font-weight: 600; display: flex; align-items: center; gap: 8px;">';
                echo '<i class="fa fa-layer-group" style="color: #667eea; font-size: 14px;"></i>';
                echo 'Custom Fields';
                echo '</h4>';
                echo '<p style="margin: 4px 0 0 0; color: #718096; font-size: 13px;">Track additional information</p>';
                echo '</div>';
                
                // Inline add button - Monday.com style
                echo '<div class="inline-actions" style="display: flex; gap: 8px;">';
                
                // Add Existing Field Button (only show if there are available fields)
                if (!empty($availableFields)) {
                    echo '<button type="button" class="btn btn-sm btn-outline-primary" onclick="showInlineFieldSelector()" style="display: flex; align-items: center; gap: 6px; padding: 6px 12px; font-size: 13px; border: 1px solid #cbd5e0; background: white; color: #4a5568; border-radius: 6px; cursor: pointer; transition: all 0.2s;" onmouseover="this.style.borderColor=\'#667eea\'; this.style.color=\'#667eea\';" onmouseout="this.style.borderColor=\'#cbd5e0\'; this.style.color=\'#4a5568\';">';
                    echo '<i class="fa fa-plus-circle" style="font-size: 12px;"></i>';
                    echo 'Add Field';
                    echo '</button>';
                }
                
                // Create New Field Button
                echo '<button type="button" class="btn btn-sm btn-primary" onclick="showInlineFieldCreator()" style="display: flex; align-items: center; gap: 6px; padding: 6px 12px; font-size: 13px; background: #667eea; color: white; border: none; border-radius: 6px; cursor: pointer; transition: all 0.2s;" onmouseover="this.style.background=\'#5a67d8\';" onmouseout="this.style.background=\'#667eea\';">';
                echo '<i class="fa fa-plus" style="font-size: 12px;"></i>';
                echo 'Create New';
                echo '</button>';
                echo '</div>';
                echo '</div>';

                // Inline Field Selector (Monday.com style dropdown)
                if (!empty($availableFields)) {
                    echo '<div id="inlineFieldSelector" class="inline-field-selector" style="display: none; position: absolute; background: white; border: 1px solid #e2e8f0; border-radius: 8px; box-shadow: 0 10px 25px rgba(0,0,0,0.15); padding: 16px; min-width: 300px; z-index: 1000; margin-top: 8px;">';
                    echo '<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">';
                    echo '<h6 style="margin: 0; color: #2d3748; font-size: 14px; font-weight: 600;">Add Existing Field</h6>';
                    echo '<button type="button" onclick="hideInlineFieldSelector()" style="background: none; border: none; color: #a0aec0; cursor: pointer; padding: 4px; border-radius: 4px;" onmouseover="this.style.background=\'#f7fafc\'; this.style.color=\'#4a5568\';" onmouseout="this.style.background=\'none\'; this.style.color=\'#a0aec0\';">';
                    echo '<i class="fa fa-times"></i>';
                    echo '</button>';
                    echo '</div>';
                    
                    echo '<div class="field-search" style="margin-bottom: 16px;">';
                    echo '<input type="text" id="fieldSearch" placeholder="Search fields..." style="width: 100%; padding: 8px 12px; border: 1px solid #e2e8f0; border-radius: 6px; font-size: 13px;" onkeyup="filterAvailableFields()">';
                    echo '</div>';
                    
                    echo '<div class="available-fields-list" style="max-height: 200px; overflow-y: auto;">';
                    foreach ($availableFields as $field) {
                        $fieldId = is_array($field) ? $field['id'] : $field->id;
                        $fieldLabel = is_array($field) ? $field['label'] : $field->label;
                        $fieldType = is_array($field) ? $field['field_type'] : $field->field_type;
                        $fieldDesc = is_array($field) ? ($field['description'] ?? '') : ($field->description ?? '');
                        
                        echo '<div class="field-option" data-field-id="' . $fieldId . '" data-field-label="' . htmlspecialchars($fieldLabel) . '" data-field-type="' . $fieldType . '" style="padding: 12px; border: 1px solid #f7fafc; border-radius: 6px; margin-bottom: 8px; cursor: pointer; transition: all 0.2s;" onmouseover="this.style.borderColor=\'#cbd5e0\'; this.style.background=\'#f7fafc\';" onmouseout="this.style.borderColor=\'#f7fafc\'; this.style.background=\'white\';" onclick="addExistingField(' . $fieldId . ', \'' . htmlspecialchars($fieldLabel) . '\', \'' . $fieldType . '\')">';
                        echo '<div style="display: flex; align-items: center; gap: 12px;">';
                        echo '<div style="width: 32px; height: 32px; background: #f7fafc; border-radius: 6px; display: flex; align-items: center; justify-content: center;">';
                        echo '<i class="fa ' . getFieldTypeIcon($fieldType) . '" style="color: #667eea; font-size: 14px;"></i>';
                        echo '</div>';
                        echo '<div style="flex: 1;">';
                        echo '<div style="font-weight: 500; color: #2d3748; margin-bottom: 2px;">' . htmlspecialchars($fieldLabel) . '</div>';
                        echo '<div style="font-size: 12px; color: #718096; text-transform: capitalize;">' . $fieldType . '</div>';
                        if ($fieldDesc) {
                            echo '<div style="font-size: 11px; color: #a0aec0; margin-top: 2px;">' . htmlspecialchars($fieldDesc) . '</div>';
                        }
                        echo '</div>';
                        echo '<div style="color: #a0aec0; font-size: 12px;">';
                        echo '<i class="fa fa-plus"></i>';
                        echo '</div>';
                        echo '</div>';
                        echo '</div>';
                    }
                    echo '</div>';
                    
                    echo '<div style="border-top: 1px solid #e2e8f0; padding-top: 16px; text-align: center;">';
                    echo '<button type="button" onclick="showInlineFieldCreator()" style="background: none; border: none; color: #667eea; font-size: 13px; cursor: pointer; text-decoration: underline;">';
                    echo 'Create new custom field instead';
                    echo '</button>';
                    echo '</div>';
                    echo '</div>';
                }

                // Inline Field Creator (Monday.com style)
                echo '<div id="inlineFieldCreator" class="inline-field-creator" style="display: none; background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 8px; padding: 20px; margin-bottom: 20px;">';
                echo '<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 16px;">';
                echo '<h6 style="margin: 0; color: #2d3748; font-size: 14px; font-weight: 600;">Create New Custom Field</h6>';
                echo '<button type="button" onclick="hideInlineFieldCreator()" style="background: none; border: none; color: #a0aec0; cursor: pointer; padding: 4px; border-radius: 4px;" onmouseover="this.style.background=\'#f7fafc\'; this.style.color=\'#4a5568\';" onmouseout="this.style.background=\'none\'; this.style.color=\'#a0aec0\';">';
                echo '<i class="fa fa-times"></i>';
                echo '</button>';
                echo '</div>';
                
                echo '<div class="field-creator-form" style="display: grid; grid-template-columns: 1fr 1fr 1fr auto; gap: 16px; align-items: end;">';
                
                // Field Label
                echo '<div>';
                echo '<label style="font-size: 12px; color: #4a5568; font-weight: 500; margin-bottom: 6px; display: block;">Field Name</label>';
                echo '<input type="text" id="newFieldLabel" placeholder="e.g., Priority, Department" style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e0; border-radius: 6px; font-size: 13px;">';
                echo '</div>';
                
                // Field Type
                echo '<div>';
                echo '<label style="font-size: 12px; color: #4a5568; font-weight: 500; margin-bottom: 6px; display: block;">Type</label>';
                echo '<select id="newFieldType" style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e0; border-radius: 6px; font-size: 13px;">';
                echo '<option value="text">Text</option>';
                echo '<option value="number">Number</option>';
                echo '<option value="select">Select</option>';
                echo '<option value="date">Date</option>';
                echo '<option value="textarea">Long Text</option>';
                echo '<option value="email">Email</option>';
                echo '<option value="url">URL</option>';
                echo '<option value="checkbox">Checkbox</option>';
                echo '</select>';
                echo '</div>';
                
                // Field Value (conditional based on type)
                echo '<div id="fieldValueContainer">';
                echo '<label style="font-size: 12px; color: #4a5568; font-weight: 500; margin-bottom: 6px; display: block;">Initial Value</label>';
                echo '<input type="text" id="newFieldValue" placeholder="Enter value (optional)" style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e0; border-radius: 6px; font-size: 13px;">';
                echo '</div>';
                
                // Create Button
                echo '<div>';
                echo '<button type="button" onclick="createInlineField()" style="background: #667eea; color: white; border: none; padding: 8px 16px; border-radius: 6px; font-size: 13px; font-weight: 500; cursor: pointer; transition: all 0.2s;" onmouseover="this.style.background=\'#5a67d8\';" onmouseout="this.style.background=\'#667eea\';">';
                echo 'Create Field';
                echo '</button>';
                echo '</div>';
                echo '</div>';
                
                // Options container for select fields
                echo '<div id="selectOptionsContainer" style="display: none; margin-top: 16px; padding-top: 16px; border-top: 1px solid #e2e8f0;">';
                echo '<label style="font-size: 12px; color: #4a5568; font-weight: 500; margin-bottom: 6px; display: block;">Options (comma-separated)</label>';
                echo '<input type="text" id="selectOptions" placeholder="Low, Medium, High" style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e0; border-radius: 6px; font-size: 13px;">';
                echo '</div>';
                
                echo '</div>';

                // Display existing custom fields in a clean, integrated way
                if (!empty($entityFields)) {
                    echo '<div class="existing-fields" style="margin-top: 20px;">';
                    foreach ($entityFields as $field) {
                        $fieldId = is_array($field) ? $field['id'] : $field->id;
                        $fieldName = 'customFields[' . $fieldId . ']';
                        $fieldValue = is_array($field) && isset($field['value']) ? $field['value'] : ($fieldValues[$fieldId] ?? (is_array($field) ? ($field['default_value'] ?? '') : ($field->default_value ?? '')));
                        $fieldType = is_array($field) ? $field['field_type'] : $field->field_type;
                        $fieldLabel = is_array($field) ? $field['label'] : $field->label;
                        $placeholder = is_array($field) ? ($field['placeholder'] ?? '') : ($field->placeholder ?? '');
                        $required = is_array($field) ? ($field['required'] ?? false) : ($field->required ?? false);
                        $options = is_array($field) ? ($field['options'] ?? []) : ($field->options ?? []);
                        
                        echo '<div class="field-row" data-field-id="' . $fieldId . '" style="display: flex; align-items: center; padding: 16px; background: white; border: 1px solid #e2e8f0; border-radius: 8px; margin-bottom: 12px; transition: all 0.2s;" onmouseover="this.style.boxShadow=\'0 2px 8px rgba(0,0,0,0.08)\';" onmouseout="this.style.boxShadow=\'none\';">';
                        
                        // Field icon and label
                        echo '<div style="display: flex; align-items: center; gap: 12px; min-width: 200px;">';
                        echo '<div style="width: 32px; height: 32px; background: #f7fafc; border-radius: 6px; display: flex; align-items: center; justify-content: center;">';
                        echo '<i class="fa ' . getFieldTypeIcon($fieldType) . '" style="color: #667eea; font-size: 14px;"></i>';
                        echo '</div>';
                        echo '<div>';
                        echo '<div style="font-weight: 500; color: #2d3748; font-size: 14px;">' . htmlspecialchars($fieldLabel) . '</div>';
                        echo '<div style="font-size: 11px; color: #718096; text-transform: capitalize;">' . $fieldType . '</div>';
                        echo '</div>';
                        echo '</div>';
                        
                        // Field input
                        echo '<div style="flex: 1; margin-left: 20px;">';
                        if ($fieldType === 'text' || $fieldType === 'email' || $fieldType === 'url' || $fieldType === 'number') {
                            echo '<input type="' . $fieldType . '" name="' . $fieldName . '" value="' . htmlspecialchars($fieldValue) . '" placeholder="' . htmlspecialchars($placeholder) . '" ' . ($required ? 'required' : '') . ' class="form-control" style="border: 1px solid #e2e8f0; border-radius: 6px; padding: 8px 12px; font-size: 13px; width: 100%;" />';
                        } elseif ($fieldType === 'textarea') {
                            echo '<textarea name="' . $fieldName . '" placeholder="' . htmlspecialchars($placeholder) . '" ' . ($required ? 'required' : '') . ' class="form-control" style="border: 1px solid #e2e8f0; border-radius: 6px; padding: 8px 12px; font-size: 13px; width: 100%; min-height: 60px; resize: vertical;">' . htmlspecialchars($fieldValue) . '</textarea>';
                        } elseif ($fieldType === 'select' || $fieldType === 'radio') {
                            if (is_string($options)) {
                                $options = json_decode($options, true) ?: [];
                            }
                            echo '<select name="' . $fieldName . '" ' . ($required ? 'required' : '') . ' class="form-control" style="border: 1px solid #e2e8f0; border-radius: 6px; padding: 8px 12px; font-size: 13px; width: 100%;">';
                            echo '<option value="">-- Select --</option>';
                            foreach ($options as $option) {
                                echo '<option value="' . htmlspecialchars($option) . '" ' . ($fieldValue == $option ? 'selected' : '') . '>' . htmlspecialchars($option) . '</option>';
                            }
                            echo '</select>';
                        } elseif ($fieldType === 'checkbox') {
                            if (is_string($options)) {
                                $options = json_decode($options, true) ?: [];
                            }
                            foreach ($options as $option) {
                                echo '<label style="display: flex; align-items: center; gap: 8px; margin-bottom: 8px;">';
                                echo '<input type="checkbox" name="' . $fieldName . '[]" value="' . htmlspecialchars($option) . '" ' . (is_array($fieldValue) && in_array($option, $fieldValue) ? 'checked' : '') . ' style="margin: 0;" />';
                                echo '<span style="font-size: 13px; color: #4a5568;">' . htmlspecialchars($option) . '</span>';
                                echo '</label>';
                            }
                        } elseif ($fieldType === 'date') {
                            echo '<input type="date" name="' . $fieldName . '" value="' . htmlspecialchars($fieldValue) . '" ' . ($required ? 'required' : '') . ' class="form-control" style="border: 1px solid #e2e8f0; border-radius: 6px; padding: 8px 12px; font-size: 13px; width: 100%;" />';
                        } elseif ($fieldType === 'datetime') {
                            echo '<input type="datetime-local" name="' . $fieldName . '" value="' . htmlspecialchars($fieldValue) . '" ' . ($required ? 'required' : '') . ' class="form-control" style="border: 1px solid #e2e8f0; border-radius: 6px; padding: 8px 12px; font-size: 13px; width: 100%;" />';
                        }
                        echo '</div>';
                        
                        // Remove button
                        echo '<button type="button" onclick="removeField(\'' . $fieldId . '\')" style="margin-left: 16px; background: #fff5f5; border: 1px solid #feb2b2; color: #c53030; padding: 8px; border-radius: 6px; font-size: 12px; cursor: pointer; transition: all 0.2s;" title="Remove field" onmouseover="this.style.background=\'#fed7d7\';" onmouseout="this.style.background=\'#fff5f5\';">';
                        echo '<i class="fa fa-trash"></i>';
                        echo '</button>';
                        echo '</div>';
                    }
                    echo '</div>';
                } else {
                    echo '<div class="empty-state" style="padding: 40px; text-align: center; background: #f7fafc; border-radius: 8px; border: 2px dashed #cbd5e0;">';
                    echo '<i class="fa fa-layer-group" style="font-size: 48px; color: #cbd5e0; margin-bottom: 16px; display: block;"></i>';
                    echo '<h5 style="color: #4a5568; font-size: 16px; font-weight: 600; margin-bottom: 8px;">No Custom Fields Yet</h5>';
                    echo '<p style="color: #718096; font-size: 14px; margin-bottom: 16px;">Add custom fields to track additional information about your tickets.</p>';
                    echo '<button type="button" onclick="showInlineFieldCreator()" style="background: #667eea; color: white; border: none; padding: 8px 20px; border-radius: 6px; font-size: 14px; font-weight: 600; cursor: pointer;">';
                    echo '<i class="fa fa-plus" style="margin-right: 6px;"></i>Create Your First Field';
                    echo '</button>';
                    echo '</div>';
                }
                echo '</div>'; // Close custom-fields-integrated

                // Helper function for field type icons
                function getFieldTypeIcon($fieldType) {
                    $icons = [
                        'text' => 'fa-font',
                        'number' => 'fa-hashtag',
                        'select' => 'fa-list',
                        'date' => 'fa-calendar',
                        'textarea' => 'fa-align-left',
                        'email' => 'fa-envelope',
                        'url' => 'fa-link',
                        'checkbox' => 'fa-check-square',
                        'radio' => 'fa-dot-circle-o',
                        'datetime' => 'fa-calendar-plus-o'
                    ];
                    return $icons[$fieldType] ?? 'fa-tag';
                }
                ?>

            </div>
        </div>

        <div class="sticky-modal-footer">
            <div class="row">
                <div class="col-md-12" style="margin-top:15px;">
                    <input type="hidden" name="saveTicket" value="1" />
                    <input type="hidden" id="saveAndCloseButton" name="saveAndCloseTicket" value="0" />

                    <input type="submit" name="saveTicket" class="saveTicketBtn" value="<?php echo $tpl->__('buttons.save'); ?>"/>
                    <input type="submit" name="saveAndCloseTicket" class="btn btn-outline" onclick="jQuery('#saveAndCloseButton').val('1');" value="<?php echo $tpl->__('buttons.save_and_close'); ?>"/>
                </div>
            </div>
        </div>

        <?php if ($ticket->id) {?>
            <br />
            <hr />
            <?php $tpl->dispatchTplEvent('beforeSubtasks', ['ticketId' => $ticket->id]); ?>
            <h4 class="widgettitle title-light"><i class="fa-solid fa-sitemap"></i> <?php echo $tpl->__('subtitles.subtasks'); ?></h4>

            <div
                id="ticketSubtasks"
                hx-get="<?= BASE_URL ?>/tickets/subtasks/get?ticketId=<?= $ticket->id ?>"
                hx-trigger="load, subtasksUpdated from:body"
                hx-indicator=".subtaskIndicator"
            ></div>
            <div class="htmx-indicator subtaskIndicator">
                Loading Subtasks ...<br /><br />
            </div>

        <h4 class="widgettitle title-light"><span
                    class="fa-solid fa-comments"></span><?php echo $tpl->__('subtitles.discussion'); ?></h4>

        <div class="row-fluid">
        <form method="post" action="<?= BASE_URL ?>/tickets/showTicket/<?php echo $ticket->id; ?>" class="formModal">
            <input type="hidden" name="comment" value="1" />
            <?php
            $tpl->assign('formUrl', ''.BASE_URL.'/tickets/showTicket/'.$ticket->id.'');

            $tpl->displaySubmodule('comments-generalComment');
            ?>
        </form>
        </div>
        <?php } ?>
    </div>
    <div class="col-md-3">

        <div class="row marginBottom">
            <div class="col-md-12">
                <h5 class="accordionTitle" id="accordion_link_tickets-organization" style="padding-bottom:15px; font-size:var(--font-size-l)">
                    <a href="javascript:void(0)"
                       class="accordion-toggle"
                       id="accordion_toggle_tickets-organization"
                       onclick="leantime.snippets.accordionToggle('tickets-organization');">
                            <i class="fa fa-angle-down"></i>
                            <span class="fa fa-folder-open"></span>
                            <?php echo $tpl->__('subtitles.organization'); ?>
                    </a>
                </h5>
                <div class="simpleAccordionContainer" id="accordion_content-tickets-organization" style="padding-left:0">

                    <!-- Type -->
                    <div class="form-group">
                        <label class="control-label"><?php echo $tpl->__('label.todo_type'); ?></label>
                        <div class="">
                            <select id='type' name='type' class="span11">
                                <?php foreach ($ticketTypes as $types) {
                                    echo "<option value='".strtolower($types)."' ";
                                    if (strtolower($types) == strtolower($ticket->type ?? '')) {
                                        echo "selected='selected'";
                                    }

                                    echo '>'.$tpl->__('label.'.strtolower($types)).'</option>';
                                } ?>
                            </select><br/>
                        </div>
                    </div>

                    <!-- Project -->
                    <div class="form-group">
                        <label class="control-label"><?= $tpl->__('label.project') ?></label>
                        <select name="projectId" class="tw-w-full">
                            <?php foreach ($allAssignedprojects as $project) { ?>
                                <option value="<?= $project['id'] ?>"
                                    <?php
                                    if ($ticket->projectId == $project['id']) {
                                        echo 'selected';
                                    } elseif (session('currentProject') == $project['id']) {
                                        echo 'selected';
                                    }
                                ?>
                                ><?= $tpl->escape($project['name']); ?></option>
                            <?php } ?>
                        </select>
                    </div>

                    <!-- Milestones -->
                    <div class="form-group">
                        <label class="control-label"><?php echo $tpl->__('label.milestone'); ?></label>
                        <div class="">
                            <div class="form-group">
                                <select  name="milestoneid"  class="span11" >
                                    <option value=""><?php echo $tpl->__('label.not_assigned_to_milestone'); ?></option>
                                    <?php foreach ($tpl->get('milestones') as $milestoneRow) {     ?>
                                        <?php echo "<option value='".$milestoneRow->id."'";

                                        if (($ticket->milestoneid == $milestoneRow->id)) {
                                            echo " selected='selected' ";
                                        }

                                        echo '>'.$tpl->escape($milestoneRow->headline).'</option>'; ?>

                                    <?php } ?>
                                </select>
                            </div>
                        </div>
                    </div>

                    <!-- Sprint -->
                    <div class="form-group">
                        <label class="control-label"><?php echo $tpl->__('label.sprint'); ?></label>
                        <div class="">

                            <select id="sprint-select" class="span11" name="sprint"
                                    data-placeholder="<?php echo $ticket->sprint ?>">
                                <option value=""><?php echo $tpl->__('label.backlog'); ?></option>
                                <?php
                                if ($tpl->get('sprints')) {
                                    foreach ($tpl->get('sprints') as $sprintRow) { ?>
                                        <option value="<?php echo $sprintRow->id; ?>"
                                            <?php if ($ticket->sprint == $sprintRow->id) {
                                                echo "selected='selected'";
                                            } ?>
                                        ><?php $tpl->e($sprintRow->name); ?></option>
                                    <?php }
                                    } ?>
                            </select>
                        </div>
                    </div>

                    <!-- Related -->
                    <div class="form-group">
                        <label class="control-label"><?php echo $tpl->__('label.related_to'); ?></label>
                        <div class="">
                            <div class="form-group">
                                <select  name="dependingTicketId"  class="span11" >
                                    <option value=""><?php echo $tpl->__('label.not_related'); ?></option>
                                    <?php
                                    if (is_array($tpl->get('ticketParents'))) {
                                        foreach ($tpl->get('ticketParents') as $ticketRow) {
                                            ?>
                                            <?php echo "<option value='".$ticketRow->id."'";

                                            if (($ticket->dependingTicketId == $ticketRow->id)) {
                                                echo " selected='selected' ";
                                            }

                                            echo '>'.$tpl->escape($ticketRow->headline).'</option>'; ?>

                                            <?php
                                        }
                                    }?>
                                </select>
                            </div>
                        </div>
                    </div>

                </div>

            </div>
        </div>

        <div class="row marginBottom">
            <div class="col-md-12">
                <h5 class="accordionTitle" id="accordion_link_tickets-dates" style="padding-bottom:15px; font-size:var(--font-size-l)">
                    <a href="javascript:void(0)"
                       class="accordion-toggle"
                       id="accordion_toggle_tickets-dates"
                       onclick="leantime.snippets.accordionToggle('tickets-dates');">
                        <i class="fa fa-angle-down"></i>
                        <span class="fa fa-calendar"></span>
                        <?php echo $tpl->__('subtitles.schedule'); ?>
                    </a>
                </h5>
                <div class="simpleAccordionContainer" id="accordion_content-tickets-dates" style="padding-left:0">
                    <div class="form-group">
                        <label class=" control-label"><?php echo $tpl->__('label.working_date_from'); ?></label>
                        <div class="">
                            <input type="text" class="editFrom" style="width:100px;" name="editFrom" autocomplete="off"
                                   value="<?= format($ticket->editFrom)->date(); ?>" placeholder="<?= $tpl->__('language.dateformat') ?>"/>
                            <input type="time" class="timepicker" style="width:120px;" id="timeFrom" autocomplete="off"
                                   value="<?= format($ticket->editFrom)->time24(); ?>"
                                   name="timeFrom"/>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class=" control-label"><?php echo $tpl->__('label.working_date_to'); ?></label>
                        <div class="">
                            <input type="text" class="editTo" style="width:100px;" name="editTo" autocomplete="off"
                                   value="<?= format($ticket->editTo)->date() ?>" placeholder="<?= $tpl->__('language.dateformat') ?>"/>
                            <input type="time" class="timepicker" style="width:120px;" id="timeTo" autocomplete="off"
                                   value="<?= format($ticket->editTo)->time24() ?>"
                                   name="timeTo"/>
                        </div>
                    </div>

                    <div class="form-group">
                        <label class=" control-label"><?php echo $tpl->__('label.planned_hours'); ?> / <?php echo $tpl->__('label.estimated_hours_remaining'); ?></label>
                        <div class="">
                            <input type="text" value="<?php $tpl->e($ticket->planHours); ?>" name="planHours" style="width:45px;"/>&nbsp;/&nbsp;
                            <input type="text" value="<?php $tpl->e($ticket->hourRemaining); ?>" name="hourRemaining" style="width:45px;"/>
                            <a href="javascript:void(0)" class="infoToolTip" data-placement="left" data-toggle="tooltip" data-tippy-content="<?php echo $tpl->__('tooltip.how_many_hours_remaining'); ?>">
                                &nbsp;<i class="fa fa-question-circle"></i>&nbsp;
                            </a>
                        </div>
                    </div>


                </div>

            </div>
        </div>

        <?php $tpl->dispatchTplEvent('beforeEndRightColumn', ['ticket' => $ticket]); ?>
    </div>
</div>

<link rel="stylesheet" href="<?= BASE_URL ?>/css/custom-fields.css">
<script>

    jQuery(document).ready(function(){
        //Set accordion states
        //All accordions start open
        leantime.editorController.initComplexEditor();
        
        // Initialize custom fields functionality
        initCustomFields();

    });

    leantime.editorController.initComplexEditor();

    Prism.highlightAll();

    // Custom fields dynamic functionality
    var dynamicFieldCounter = 1000; // Start with high ID to avoid conflicts - global scope
    
    function initCustomFields() {
    
    window.showInlineFieldSelector = function() {
        jQuery('#inlineFieldSelector').slideDown(300);
        jQuery('#fieldSearch').focus();
    }

    window.showInlineFieldCreator = function() {
        jQuery('#inlineFieldCreator').slideDown(300);
        jQuery('#newFieldLabel').focus();
    }

    window.hideInlineFieldSelector = function() {
        jQuery('#inlineFieldSelector').slideUp();
    }

    window.hideInlineFieldCreator = function() {
        jQuery('#inlineFieldCreator').slideUp();
    }

    window.filterAvailableFields = function() {
        var searchTerm = jQuery('#fieldSearch').val().toLowerCase();
        jQuery('.field-option').each(function() {
            var fieldLabel = jQuery(this).data('field-label').toLowerCase();
            if (fieldLabel.includes(searchTerm)) {
                jQuery(this).show();
            } else {
                jQuery(this).hide();
            }
        });
    }

    window.addExistingField = function(fieldId, label, type) {
        var form = jQuery('form.formModal');
        var fieldName = 'customFields[' + fieldId + ']';
        var fieldValue = ''; // Default value for existing fields

        // Determine the value based on field type
        if (type === 'select') {
            var options = jQuery('#selectOptions').val();
            if (options) {
                var optionArray = options.split(',').map(function(opt) { return opt.trim(); });
                fieldValue = optionArray[0]; // Default to the first option
            }
        } else {
            fieldValue = jQuery('#newFieldValue').val(); // Use the value from the creator form
        }

        // Create the field HTML
        var fieldHtml = '<input type="hidden" name="addExistingFields[]" value="' + fieldId + '">';
        form.append(fieldHtml);

        // Trigger form submission
        jQuery('.saveTicketBtn').click();
    }

    window.createInlineField = function() {
        var label = jQuery('#newFieldLabel').val().trim();
        var type = jQuery('#newFieldType').val();
        var value = jQuery('#newFieldValue').val().trim();
        var options = jQuery('#selectOptions').val();

        if (!label) {
            alert('Field name is required.');
            jQuery('#newFieldLabel').focus();
            return;
        }

        if (type === 'select' && !options) {
            alert('Options are required for Select fields.');
            jQuery('#selectOptions').focus();
            return;
        }

        jQuery('#inlineFieldCreator').slideUp(300);

        // Create a dynamic field ID
        var fieldId = 'dynamic_' + dynamicFieldCounter++;
        
        // Add the field to the form with beautiful design
        var fieldHtml = '<div class="form-group custom-field-row" data-field-id="' + fieldId + '" style="display: none; align-items: center; margin-bottom: 12px; padding: 14px; background: white; border-radius: 8px; border: 1px solid #e2e8f0; transition: all 0.2s;">';
        fieldHtml += '<input type="hidden" name="dynamicFieldLabels[' + fieldId + ']" value="' + escapeHtml(label) + '">';
        fieldHtml += '<input type="hidden" name="dynamicFieldTypes[' + fieldId + ']" value="' + type + '">';
        fieldHtml += '<label style="min-width: 160px; margin: 0; font-size: 14px; color: #4a5568; font-weight: 500;">' + escapeHtml(label) + '</label>';
        fieldHtml += '<div style="flex: 1; margin-left: 20px;">';
        
        if (type === 'textarea') {
            fieldHtml += '<textarea name="customFields[' + fieldId + ']" class="form-control" style="font-size: 13px;">' + escapeHtml(value) + '</textarea>';
        } else if (type === 'select') {
            fieldHtml += '<select name="customFields[' + fieldId + ']" class="form-control" style="font-size: 13px;">';
            fieldHtml += '<option value="">-- Select --</option>';
            if (options) {
                var optionArray = options.split(',').map(function(opt) { return opt.trim(); });
                for (var i = 0; i < optionArray.length; i++) {
                    fieldHtml += '<option value="' + escapeHtml(optionArray[i]) + '">' + escapeHtml(optionArray[i]) + '</option>';
                }
            }
            fieldHtml += '</select>';
        } else if (type === 'date') {
            fieldHtml += '<input type="date" name="customFields[' + fieldId + ']" value="' + escapeHtml(value) + '" class="form-control" style="font-size: 13px;">';
        } else {
            fieldHtml += '<input type="' + type + '" name="customFields[' + fieldId + ']" value="' + escapeHtml(value) + '" class="form-control" style="font-size: 13px;">';
        }
        
        fieldHtml += '</div>';
        fieldHtml += '<button type="button" class="btn-remove-field" onclick="removeField(\'' + fieldId + '\')" style="margin-left: 12px; background: #fff5f5; border: 1px solid #feb2b2; color: #c53030; padding: 6px 10px; border-radius: 6px; font-size: 12px; cursor: pointer; transition: all 0.2s;" title="Remove field"><i class="fa fa-trash"></i></button>';
        fieldHtml += '</div>';
        
        // Remove the empty state if it exists
        jQuery('.empty-state').fadeOut(200, function() {
            jQuery(this).remove();
        });
        
        // Add the field before the new field interface with animation
        var $newField = jQuery(fieldHtml);
        jQuery('#newFieldInterface').before($newField);
        
        // Animate the field appearance
        $newField.css('display', 'flex').hide().fadeIn(300);
        
        // Add hover effects
        $newField.hover(
            function() {
                jQuery(this).css({'box-shadow': '0 2px 8px rgba(0,0,0,0.08)', 'border-color': '#cbd5e0'});
            },
            function() {
                jQuery(this).css({'box-shadow': 'none', 'border-color': '#e2e8f0'});
            }
        );
        
        // Clear and hide the interface with animation
        jQuery('#inlineFieldCreator').slideUp(300, function() {
            hideInlineFieldCreator();
        });
    }
    
    window.escapeHtml = function(text) {
        var map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.replace(/[&<>"']/g, function(m) { return map[m]; });
    }
    
    // Remove field function
    window.removeField = function(fieldId) {
        if (confirm('Are you sure you want to remove this field?')) {
            // Add a hidden input to mark this field for removal if it's a database field
            if (!fieldId.toString().startsWith('dynamic_')) {
                var form = jQuery('form.formModal');
                form.append('<input type="hidden" name="removeFields[]" value="' + fieldId + '">');
                
                // Submit the form to save the removal
                jQuery('.saveTicketBtn').click();
            } else {
                // For dynamic fields, just remove from DOM
                jQuery('[data-field-id="' + fieldId + '"]').fadeOut(300, function() {
                    jQuery(this).remove();
                    
                                    // If no fields left, show the beautiful empty state
                if (jQuery('.custom-field-row').length === 0) {
                    var emptyMsg = '<div class="empty-state" style="display: none; padding: 40px; text-align: center; background: #f7fafc; border-radius: 8px; border: 2px dashed #cbd5e0;">';
                    emptyMsg += '<i class="fa fa-layer-group" style="font-size: 48px; color: #cbd5e0; margin-bottom: 16px; display: block;"></i>';
                    emptyMsg += '<h5 style="color: #4a5568; font-size: 16px; font-weight: 600; margin-bottom: 8px;">No Custom Fields Yet</h5>';
                    emptyMsg += '<p style="color: #718096; font-size: 14px; margin-bottom: 16px;">Add custom fields to capture additional information about your tickets.</p>';
                    emptyMsg += '<button type="button" onclick="showInlineFieldCreator()" style="background: #667eea; color: white; border: none; padding: 8px 20px; border-radius: 6px; font-size: 14px; font-weight: 600; cursor: pointer;">';
                    emptyMsg += '<i class="fa fa-plus" style="margin-right: 6px;"></i>Get Started';
                    emptyMsg += '</button>';
                    emptyMsg += '</div>';
                    jQuery('#newFieldInterface').before(jQuery(emptyMsg).fadeIn(300));
                }
                });
            }
        }
    }
    
    // Update field label function
    window.updateFieldLabel = function(element, fieldId) {
        var newLabel = jQuery(element).text().trim();
        if (newLabel === '') {
            jQuery(element).text('Field Label');
        }
        // For database fields, we'd need to save this change
        // For now, it just updates the display
    }
    
    // Initialize field type change handler
    jQuery('#newFieldType').change(function() {
        var type = jQuery(this).val();
        var valueContainer = jQuery('#fieldValueContainer');
        var optionsContainer = jQuery('#selectOptionsContainer');
        
        // Reset containers
        valueContainer.find('input, textarea').remove();
        optionsContainer.hide();
        
        if (type === 'select') {
            // Show options input for select fields
            optionsContainer.show();
            // Create text input for initial value
            valueContainer.html('<input type="text" id="newFieldValue" placeholder="Enter value (optional)" style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e0; border-radius: 6px; font-size: 13px;">');
        } else if (type === 'textarea') {
            // Create textarea for long text
            valueContainer.html('<textarea id="newFieldValue" placeholder="Enter text (optional)" style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e0; border-radius: 6px; font-size: 13px; min-height: 60px; resize: vertical;"></textarea>');
        } else if (type === 'date') {
            // Create date input
            valueContainer.html('<input type="date" id="newFieldValue" style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e0; border-radius: 6px; font-size: 13px;">');
        } else if (type === 'number') {
            // Create number input
            valueContainer.html('<input type="number" id="newFieldValue" placeholder="Enter number (optional)" style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e0; border-radius: 6px; font-size: 13px;">');
        } else if (type === 'email') {
            // Create email input
            valueContainer.html('<input type="email" id="newFieldValue" placeholder="Enter email (optional)" style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e0; border-radius: 6px; font-size: 13px;">');
        } else if (type === 'url') {
            // Create URL input
            valueContainer.html('<input type="url" id="newFieldValue" placeholder="Enter URL (optional)" style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e0; border-radius: 6px; font-size: 13px;">');
        } else if (type === 'checkbox') {
            // Create text input for checkbox options
            valueContainer.html('<input type="text" id="newFieldValue" placeholder="Enter options separated by commas (e.g., Yes, No)" style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e0; border-radius: 6px; font-size: 13px;">');
        } else {
            // Default text input
            valueContainer.html('<input type="text" id="newFieldValue" placeholder="Enter value (optional)" style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e0; border-radius: 6px; font-size: 13px;">');
        }
    });

    // Position the field selector dropdown properly
    jQuery('.inline-actions').on('click', '.btn-outline-primary', function(e) {
        var button = jQuery(this);
        var selector = jQuery('#inlineFieldSelector');
        var buttonOffset = button.offset();
        var buttonWidth = button.outerWidth();
        
        selector.css({
            'position': 'absolute',
            'top': buttonOffset.top + button.outerHeight() + 5,
            'left': buttonOffset.left + buttonWidth - selector.outerWidth()
        });
    });

    // Close dropdowns when clicking outside
    jQuery(document).on('click', function(e) {
        if (!jQuery(e.target).closest('.inline-field-selector, .inline-actions').length) {
            jQuery('#inlineFieldSelector').slideUp();
        }
        if (!jQuery(e.target).closest('.inline-field-creator, .inline-actions').length) {
            jQuery('#inlineFieldCreator').slideUp();
        }
    });

    // Clear form when hiding creator
    window.hideInlineFieldCreator = function() {
        jQuery('#inlineFieldCreator').slideUp();
        jQuery('#newFieldLabel').val('');
        jQuery('#newFieldValue').val('');
        jQuery('#selectOptions').val('');
        jQuery('#selectOptionsContainer').hide();
        // Reset to default text input
        jQuery('#fieldValueContainer').html('<input type="text" id="newFieldValue" placeholder="Enter value (optional)" style="width: 100%; padding: 8px 12px; border: 1px solid #cbd5e0; border-radius: 6px; font-size: 13px;">');
    }
</script>
