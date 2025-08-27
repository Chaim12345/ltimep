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
                
                <!-- Custom Fields Section -->
                <?php 
                // Custom Fields Section
                $customFieldsService = app()->make(\Leantime\Domain\Customfields\Services\Customfields::class);
                $entityFields = $customFieldsService->getFieldsByEntity('ticket', $ticket->id);
                $fieldValues = $customFieldsService->getFieldValues('ticket', $ticket->id);
                $availableFields = $customFieldsService->getAvailableFieldsForEntity('ticket', $ticket->id);

                // Always show custom fields section with modern design
                echo '<div class="custom-fields-section" style="margin-top: 20px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); padding: 2px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.1);">';
                echo '<div style="background: white; border-radius: 11px; padding: 20px;">';
                echo '<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">';
                echo '<div>';
                echo '<h4 style="margin: 0; color: #2d3748; font-size: 18px; font-weight: 700; letter-spacing: -0.5px;">Custom Fields</h4>';
                echo '<p style="margin: 0; color: #718096; font-size: 13px; margin-top: 4px;">Add custom data to track anything</p>';
                echo '</div>';
                
                echo '<div style="display: flex; gap: 10px;">';
                
                // Add Existing Field Button (only show if there are available fields)
                if (!empty($availableFields)) {
                    echo '<button type="button" class="add-existing-field-btn" onclick="showAddExistingFieldInterface()" style="background: linear-gradient(135deg, #48bb78 0%, #38a169 100%); color: white; border: none; padding: 8px 16px; border-radius: 8px; font-size: 14px; font-weight: 600; cursor: pointer; transition: all 0.3s ease; box-shadow: 0 2px 4px rgba(0,0,0,0.1);" onmouseover="this.style.transform=\'translateY(-2px)\'; this.style.boxShadow=\'0 4px 8px rgba(0,0,0,0.2)\';" onmouseout="this.style.transform=\'translateY(0)\'; this.style.boxShadow=\'0 2px 4px rgba(0,0,0,0.1)\';">';
                    echo '<i class="fa fa-plus-circle" style="margin-right: 6px;"></i>Add Existing';
                    echo '</button>';
                }
                
                // Beautiful add field button with hover effect
                echo '<button type="button" class="add-field-btn" onclick="showAddFieldInterface()" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; padding: 8px 16px; border-radius: 8px; font-size: 14px; font-weight: 600; cursor: pointer; transition: all 0.3s ease; box-shadow: 0 2px 4px rgba(0,0,0,0.1);" onmouseover="this.style.transform=\'translateY(-2px)\'; this.style.boxShadow=\'0 4px 8px rgba(0,0,0,0.2)\';" onmouseout="this.style.transform=\'translateY(0)\'; this.style.boxShadow=\'0 2px 4px rgba(0,0,0,0.1)\';">';
                echo '<i class="fa fa-plus" style="margin-right: 6px;"></i>Add New';
                echo '</button>';
                echo '</div>';
                echo '</div>';

                // Add Existing Field Interface
                if (!empty($availableFields)) {
                    echo '<div id="addExistingFieldInterface" style="display: none; background: linear-gradient(to right, #f0fff4, #e6fffa); padding: 20px; border-radius: 10px; margin-bottom: 20px; border: 1px solid #9ae6b4; position: relative;">';
                    echo '<button type="button" onclick="cancelAddExistingField()" style="position: absolute; top: 10px; right: 10px; background: none; border: none; color: #68d391; font-size: 20px; cursor: pointer; padding: 0; width: 30px; height: 30px; display: flex; align-items: center; justify-content: center; border-radius: 50%; transition: all 0.2s;" onmouseover="this.style.background=\'#f0fff4\'; this.style.color=\'#38a169\';" onmouseout="this.style.background=\'none\'; this.style.color=\'#68d391\';">';
                    echo '<i class="fa fa-times"></i>';
                    echo '</button>';
                    
                    echo '<h5 style="color: #2f855a; font-size: 16px; font-weight: 600; margin-bottom: 16px;">Add Existing Custom Fields</h5>';
                    echo '<p style="color: #4a5568; font-size: 14px; margin-bottom: 16px;">Select from available custom fields to add to this ticket:</p>';
                    
                    echo '<div class="available-fields-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 12px; margin-bottom: 20px;">';
                    foreach ($availableFields as $field) {
                        $fieldId = is_array($field) ? $field['id'] : $field->id;
                        $fieldLabel = is_array($field) ? $field['label'] : $field->label;
                        $fieldType = is_array($field) ? $field['field_type'] : $field->field_type;
                        $fieldDesc = is_array($field) ? ($field['description'] ?? '') : ($field->description ?? '');
                        
                        echo '<div class="available-field-item" style="background: white; border: 1px solid #c6f6d5; border-radius: 8px; padding: 16px; cursor: pointer; transition: all 0.2s;" onmouseover="this.style.borderColor=\'#68d391\'; this.style.boxShadow=\'0 2px 8px rgba(0,0,0,0.1)\';" onmouseout="this.style.borderColor=\'#c6f6d5\'; this.style.boxShadow=\'none\';" onclick="selectExistingField(' . $fieldId . ')">';
                        echo '<div style="display: flex; align-items: center; gap: 12px;">';
                        echo '<input type="checkbox" id="field_' . $fieldId . '" name="addExistingFields[]" value="' . $fieldId . '" style="margin: 0;">';
                        echo '<div style="flex: 1;">';
                        echo '<div style="font-weight: 600; color: #2d3748; margin-bottom: 4px;">' . htmlspecialchars($fieldLabel) . '</div>';
                        echo '<div style="font-size: 12px; color: #718096; text-transform: uppercase; letter-spacing: 0.5px;">' . ucfirst($fieldType) . '</div>';
                        if ($fieldDesc) {
                            echo '<div style="font-size: 12px; color: #a0aec0; margin-top: 4px;">' . htmlspecialchars($fieldDesc) . '</div>';
                        }
                        echo '</div>';
                        echo '</div>';
                        echo '</div>';
                    }
                    echo '</div>';
                    
                    echo '<div style="text-align: right;">';
                    echo '<button type="button" onclick="addSelectedExistingFields()" style="background: linear-gradient(135deg, #48bb78 0%, #38a169 100%); color: white; border: none; padding: 10px 24px; border-radius: 6px; font-size: 14px; font-weight: 600; cursor: pointer; transition: all 0.2s;" onmouseover="this.style.transform=\'scale(1.05)\';" onmouseout="this.style.transform=\'scale(1)\';">';
                    echo '<i class="fa fa-check" style="margin-right: 6px;"></i>Add Selected Fields';
                    echo '</button>';
                    echo '</div>';
                    echo '</div>';
                }
                
                // Beautiful new field interface with animations
                echo '<div id="newFieldInterface" style="display: none; background: linear-gradient(to right, #f7fafc, #edf2f7); padding: 20px; border-radius: 10px; margin-bottom: 20px; border: 1px solid #e2e8f0; position: relative;">';
                
                // Close button
                echo '<button type="button" onclick="cancelNewField()" style="position: absolute; top: 10px; right: 10px; background: none; border: none; color: #a0aec0; font-size: 20px; cursor: pointer; padding: 0; width: 30px; height: 30px; display: flex; align-items: center; justify-content: center; border-radius: 50%; transition: all 0.2s;" onmouseover="this.style.background=\'#f7fafc\'; this.style.color=\'#4a5568\';" onmouseout="this.style.background=\'none\'; this.style.color=\'#a0aec0\';">';
                echo '<i class="fa fa-times"></i>';
                echo '</button>';
                
                echo '<div class="row">';
                
                // Step 1: Field Type Selection with icons
                echo '<div class="col-md-12 mb-3">';
                echo '<label style="font-size: 12px; color: #4a5568; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px; display: block;">Step 1: Choose Field Type</label>';
                echo '<div class="field-type-selector" style="display: flex; gap: 10px; flex-wrap: wrap;">';
                
                $fieldTypes = [
                    'text' => ['icon' => 'fa-font', 'label' => 'Text', 'color' => '#4299e1'],
                    'number' => ['icon' => 'fa-hashtag', 'label' => 'Number', 'color' => '#48bb78'],
                    'select' => ['icon' => 'fa-list', 'label' => 'Select', 'color' => '#ed8936'],
                    'date' => ['icon' => 'fa-calendar', 'label' => 'Date', 'color' => '#9f7aea'],
                    'textarea' => ['icon' => 'fa-align-left', 'label' => 'Long Text', 'color' => '#38b2ac'],
                    'email' => ['icon' => 'fa-envelope', 'label' => 'Email', 'color' => '#f56565'],
                    'url' => ['icon' => 'fa-link', 'label' => 'URL', 'color' => '#3182ce'],
                    'checkbox' => ['icon' => 'fa-check-square', 'label' => 'Checkbox', 'color' => '#68d391']
                ];
                
                foreach ($fieldTypes as $value => $type) {
                    echo '<div class="field-type-option" data-type="' . $value . '" onclick="selectFieldType(\'' . $value . '\')" style="background: white; border: 2px solid #e2e8f0; border-radius: 8px; padding: 12px 16px; cursor: pointer; transition: all 0.2s; display: flex; align-items: center; gap: 8px;" onmouseover="this.style.borderColor=\'' . $type['color'] . '\'; this.style.transform=\'scale(1.05)\';" onmouseout="if(!this.classList.contains(\'selected\')) { this.style.borderColor=\'#e2e8f0\'; this.style.transform=\'scale(1)\'; }">';
                    echo '<i class="fa ' . $type['icon'] . '" style="color: ' . $type['color'] . '; font-size: 16px;"></i>';
                    echo '<span style="font-size: 14px; font-weight: 500; color: #2d3748;">' . $type['label'] . '</span>';
                    echo '</div>';
                }
                
                echo '</div>';
                echo '<input type="hidden" id="newFieldType" value="text">';
                echo '</div>';
                
                // Step 2: Field Details
                echo '<div class="col-md-12">';
                echo '<label style="font-size: 12px; color: #4a5568; font-weight: 600; text-transform: uppercase; letter-spacing: 0.5px; margin-bottom: 8px; display: block;">Step 2: Field Details</label>';
                echo '<div class="row">';
                
                // Field Name
                echo '<div class="col-md-4">';
                echo '<div class="form-group" style="margin-bottom: 0;">';
                echo '<label style="font-size: 13px; color: #4a5568; margin-bottom: 6px; display: block;">Field Name *</label>';
                echo '<input type="text" id="newFieldLabel" placeholder="e.g., Department, Priority, Status" class="form-control" style="border: 1px solid #cbd5e0; border-radius: 6px; font-size: 14px; padding: 8px 12px; transition: all 0.2s;" onfocus="this.style.borderColor=\'#667eea\'; this.style.boxShadow=\'0 0 0 3px rgba(102, 126, 234, 0.1)\';" onblur="this.style.borderColor=\'#cbd5e0\'; this.style.boxShadow=\'none\';">';
                echo '</div>';
                echo '</div>';
                
                // Field Value
                echo '<div class="col-md-6">';
                echo '<div class="form-group" style="margin-bottom: 0;">';
                echo '<label style="font-size: 13px; color: #4a5568; margin-bottom: 6px; display: block;">Initial Value</label>';
                echo '<input type="text" id="newFieldValue" placeholder="Enter initial value (optional)" class="form-control" style="border: 1px solid #cbd5e0; border-radius: 6px; font-size: 14px; padding: 8px 12px; transition: all 0.2s;" onfocus="this.style.borderColor=\'#667eea\'; this.style.boxShadow=\'0 0 0 3px rgba(102, 126, 234, 0.1)\';" onblur="this.style.borderColor=\'#cbd5e0\'; this.style.boxShadow=\'none\';">';
                echo '<select id="newFieldSelectValue" class="form-control" style="display: none; border: 1px solid #cbd5e0; border-radius: 6px; font-size: 14px; padding: 8px 12px;">';
                echo '<option value="">-- Select --</option>';
                echo '</select>';
                echo '<textarea id="newFieldTextareaValue" placeholder="Enter text (optional)" class="form-control" style="display: none; border: 1px solid #cbd5e0; border-radius: 6px; font-size: 14px; padding: 8px 12px; min-height: 80px; resize: vertical;"></textarea>';
                echo '<div id="selectOptionsContainer" style="display: none;">';
                echo '<input type="text" id="selectOptions" placeholder="Enter options separated by commas (e.g., Low, Medium, High)" class="form-control" style="border: 1px solid #cbd5e0; border-radius: 6px; font-size: 14px; padding: 8px 12px;">';
                echo '</div>';
                echo '</div>';
                echo '</div>';
                
                // Action Buttons
                echo '<div class="col-md-2">';
                echo '<div style="margin-top: 24px; display: flex; gap: 8px;">';
                echo '<button type="button" class="btn" onclick="saveNewField()" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; padding: 8px 20px; border-radius: 6px; font-size: 14px; font-weight: 600; cursor: pointer; transition: all 0.2s;" onmouseover="this.style.transform=\'scale(1.05)\';" onmouseout="this.style.transform=\'scale(1)\';">';
                echo '<i class="fa fa-check" style="margin-right: 4px;"></i>Add';
                echo '</button>';
                echo '</div>';
                echo '</div>';
                
                echo '</div>';
                echo '</div>';
                
                echo '</div>';
                
                if (!empty($entityFields)) {
                    foreach ($entityFields as $field) {
                        // Handle both object and array formats (getFieldsByEntity returns arrays)
                        $fieldId = is_array($field) ? $field['id'] : $field->id;
                        $fieldName = 'customFields[' . $fieldId . ']';
                        // Use the value from the field array if it exists, otherwise get from fieldValues
                        $fieldValue = is_array($field) && isset($field['value']) ? $field['value'] : ($fieldValues[$fieldId] ?? (is_array($field) ? ($field['default_value'] ?? '') : ($field->default_value ?? '')));
                        ?>
                        <div class="form-group custom-field-row" data-field-id="<?= $fieldId ?>" style="display: flex; align-items: center; margin-bottom: 12px; padding: 14px; background: white; border-radius: 8px; border: 1px solid #e2e8f0; transition: all 0.2s;" onmouseover="this.style.boxShadow='0 2px 8px rgba(0,0,0,0.08)'; this.style.borderColor='#cbd5e0';" onmouseout="this.style.boxShadow='none'; this.style.borderColor='#e2e8f0';">
                            <label style="min-width: 160px; margin: 0; font-size: 14px; color: #4a5568; font-weight: 500;"><?= $tpl->escape(is_array($field) ? $field['label'] : $field->label) ?></label>
                            <div style="flex: 1; margin-left: 20px;">
                                <?php 
                                $field_type = is_array($field) ? $field['field_type'] : $field->field_type;
                                $placeholder = is_array($field) ? ($field['placeholder'] ?? '') : ($field->placeholder ?? '');
                                $required = is_array($field) ? ($field['required'] ?? false) : ($field->required ?? false);
                                $options = is_array($field) ? ($field['options'] ?? []) : ($field->options ?? []);
                                
                                if ($field_type === 'text' || $field_type === 'email' || $field_type === 'url' || $field_type === 'number') { ?>
                                    <input type="<?= $field_type ?>" name="<?= $fieldName ?>" value="<?= $tpl->escape($fieldValue) ?>" placeholder="<?= $tpl->escape($placeholder) ?>" <?= $required ? 'required' : '' ?> class="form-control" />
                                <?php } elseif ($field_type === 'textarea') { ?>
                                    <textarea name="<?= $fieldName ?>" placeholder="<?= $tpl->escape($placeholder) ?>" <?= $required ? 'required' : '' ?> class="form-control"><?= $tpl->escape($fieldValue) ?></textarea>
                                <?php } elseif ($field_type === 'select' || $field_type === 'radio') { 
                                    // Handle options that might be JSON string
                                    if (is_string($options)) {
                                        $options = json_decode($options, true) ?: [];
                                    }
                                    ?>
                                    <select name="<?= $fieldName ?>" <?= $required ? 'required' : '' ?> class="form-control">
                                        <option value="">-- Select --</option>
                                        <?php foreach ($options as $option) { ?>
                                            <option value="<?= $tpl->escape($option) ?>" <?= ($fieldValue == $option) ? 'selected' : '' ?>><?= $tpl->escape($option) ?></option>
                                        <?php } ?>
                                    </select>
                                <?php } elseif ($field_type === 'checkbox') { 
                                    // Handle options that might be JSON string
                                    if (is_string($options)) {
                                        $options = json_decode($options, true) ?: [];
                                    }
                                    ?>
                                    <?php foreach ($options as $option) { ?>
                                        <input type="checkbox" name="<?= $fieldName ?>[]" value="<?= $tpl->escape($option) ?>" <?= (is_array($fieldValue) && in_array($option, $fieldValue)) ? 'checked' : '' ?> /> <?= $tpl->escape($option) ?><br />
                                    <?php } ?>
                                <?php } elseif ($field_type === 'date') { ?>
                                    <input type="date" name="<?= $fieldName ?>" value="<?= $tpl->escape($fieldValue) ?>" <?= $required ? 'required' : '' ?> class="form-control" />
                                <?php } elseif ($field_type === 'datetime') { ?>
                                    <input type="datetime-local" name="<?= $fieldName ?>" value="<?= $tpl->escape($fieldValue) ?>" <?= $required ? 'required' : '' ?> class="form-control" />
                                <?php } ?>
                            </div>
                            <button type="button" class="btn-remove-field" onclick="removeField('<?= $fieldId ?>')" style="margin-left: 12px; background: #fff5f5; border: 1px solid #feb2b2; color: #c53030; padding: 6px 10px; border-radius: 6px; font-size: 12px; cursor: pointer; transition: all 0.2s;" title="Remove field" onmouseover="this.style.background='#fc8181'; this.style.color='white';" onmouseout="this.style.background='#fff5f5'; this.style.color='#c53030';">
                                <i class="fa fa-trash"></i>
                            </button>
                        </div>
                        <?php
                    }
                } else {
                    echo '<div class="empty-state" style="padding: 40px; text-align: center; background: #f7fafc; border-radius: 8px; border: 2px dashed #cbd5e0;">';
                    echo '<i class="fa fa-layer-group" style="font-size: 48px; color: #cbd5e0; margin-bottom: 16px; display: block;"></i>';
                    echo '<h5 style="color: #4a5568; font-size: 16px; font-weight: 600; margin-bottom: 8px;">No Custom Fields Yet</h5>';
                    echo '<p style="color: #718096; font-size: 14px; margin-bottom: 16px;">Add custom fields to capture additional information about your tickets.</p>';
                    echo '<button type="button" onclick="showAddFieldInterface()" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; padding: 8px 20px; border-radius: 6px; font-size: 14px; font-weight: 600; cursor: pointer;">';
                    echo '<i class="fa fa-plus" style="margin-right: 6px;"></i>Get Started';
                    echo '</button>';
                    echo '</div>';
                }
                echo '</div>'; // Close white background
                echo '</div>'; // Close custom-fields-section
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
    
    window.showAddFieldInterface = function() {
        jQuery('#newFieldInterface').slideDown(300);
        jQuery('#newFieldLabel').focus();
        // Select text type by default
        selectFieldType('text');
    }

    window.showAddExistingFieldInterface = function() {
        jQuery('#addExistingFieldInterface').slideDown(300);
        // No default selection for existing fields
    }

    window.cancelAddExistingField = function() {
        jQuery('#addExistingFieldInterface').slideUp();
    }

    window.selectFieldType = function(type) {
        // Update visual selection
        jQuery('.field-type-option').each(function() {
            var $this = jQuery(this);
            if ($this.data('type') === type) {
                $this.addClass('selected');
                $this.css({
                    'border-color': $this.find('i').css('color'),
                    'background': '#f0f4ff'
                });
            } else {
                $this.removeClass('selected');
                $this.css({
                    'border-color': '#e2e8f0',
                    'background': 'white'
                });
            }
        });
        
        // Update hidden field
        jQuery('#newFieldType').val(type);
        
        // Show/hide appropriate input fields
        jQuery('#newFieldValue, #newFieldSelectValue, #newFieldTextareaValue, #selectOptionsContainer').hide();
        
        if (type === 'textarea') {
            jQuery('#newFieldTextareaValue').show();
        } else if (type === 'select') {
            jQuery('#selectOptionsContainer').show();
            jQuery('#newFieldSelectValue').show();
        } else {
            jQuery('#newFieldValue').show();
            if (type === 'date') {
                jQuery('#newFieldValue').attr('type', 'date');
            } else if (type === 'number') {
                jQuery('#newFieldValue').attr('type', 'number');
            } else if (type === 'email') {
                jQuery('#newFieldValue').attr('type', 'email');
            } else if (type === 'url') {
                jQuery('#newFieldValue').attr('type', 'url');
            } else if (type === 'checkbox') {
                jQuery('#newFieldValue').attr('type', 'checkbox');
            } else {
                jQuery('#newFieldValue').attr('type', 'text');
            }
        }
    }
    
    window.cancelNewField = function() {
        jQuery('#newFieldInterface').slideUp();
        jQuery('#newFieldLabel').val('');
        jQuery('#newFieldValue').val('');
        jQuery('#newFieldTextareaValue').val('');
        jQuery('#newFieldType').val('text').trigger('change');
    }
    
    window.saveNewField = function() {
        var label = jQuery('#newFieldLabel').val().trim();
        var type = jQuery('#newFieldType').val();
        var value = '';
        
        if (!label) {
            // Show error with animation
            jQuery('#newFieldLabel').css('border-color', '#fc8181');
            jQuery('#newFieldLabel').attr('placeholder', 'Field name is required');
            setTimeout(function() {
                jQuery('#newFieldLabel').css('border-color', '#cbd5e0');
                jQuery('#newFieldLabel').attr('placeholder', 'e.g., Department, Priority, Status');
            }, 2000);
            jQuery('#newFieldLabel').focus();
            return;
        }
        
        // Get the value based on field type
        if (type === 'textarea') {
            value = jQuery('#newFieldTextareaValue').val();
        } else if (type === 'select') {
            // For select, we need to populate options first
            var options = jQuery('#selectOptions').val();
            if (options) {
                var optionArray = options.split(',').map(function(opt) { return opt.trim(); });
                value = jQuery('#newFieldSelectValue').val() || optionArray[0];
            }
        } else {
            value = jQuery('#newFieldValue').val();
        }
        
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
        jQuery('#newFieldInterface').slideUp(300, function() {
            cancelNewField();
        });
    }

    window.selectExistingField = function(fieldId) {
        // Get the field data from the available fields
        var $fieldItem = jQuery('#field_' + fieldId).closest('.available-field-item');
        var fieldLabel = $fieldItem.find('div:last-child div:first-child').text();
        var fieldType = $fieldItem.find('div:last-child div:nth-child(2)').text().toLowerCase();
        
        // Create the field HTML based on the field type
        var fieldHtml = '<div class="form-group custom-field-row" data-field-id="' + fieldId + '" style="display: flex; align-items: center; margin-bottom: 12px; padding: 14px; background: white; border-radius: 8px; border: 1px solid #e2e8f0; transition: all 0.2s;">';
        fieldHtml += '<label style="min-width: 160px; margin: 0; font-size: 14px; color: #4a5568; font-weight: 500;">' + escapeHtml(fieldLabel) + '</label>';
        fieldHtml += '<div style="flex: 1; margin-left: 20px;">';
        
        if (fieldType === 'date') {
            fieldHtml += '<input type="date" name="customFields[' + fieldId + ']" class="form-control" style="font-size: 13px;">';
        } else if (fieldType === 'textarea') {
            fieldHtml += '<textarea name="customFields[' + fieldId + ']" class="form-control" style="font-size: 13px;"></textarea>';
        } else if (fieldType === 'select') {
            fieldHtml += '<select name="customFields[' + fieldId + ']" class="form-control" style="font-size: 13px;">';
            fieldHtml += '<option value="">-- Select --</option>';
            fieldHtml += '</select>';
        } else if (fieldType === 'checkbox') {
            fieldHtml += '<input type="checkbox" name="customFields[' + fieldId + '][]" class="form-control" style="font-size: 13px;">';
        } else {
            fieldHtml += '<input type="text" name="customFields[' + fieldId + ']" class="form-control" style="font-size: 13px;">';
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
        jQuery('#addExistingFieldInterface').slideUp(300, function() {
            cancelAddExistingField();
        });
    }

    window.addSelectedExistingFields = function() {
        var selectedFields = jQuery('#addExistingFieldInterface .available-field-item input:checked').map(function() {
            return jQuery(this).val();
        }).get();

        if (selectedFields.length === 0) {
            alert('Please select at least one field to add.');
            return;
        }

        jQuery('#addExistingFieldInterface').slideUp(300);

        var form = jQuery('form.formModal');
        jQuery.each(selectedFields, function(index, fieldId) {
            form.append('<input type="hidden" name="addExistingFields[]" value="' + fieldId + '">');
        });

        jQuery('.saveTicketBtn').click();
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
                    emptyMsg += '<button type="button" onclick="showAddFieldInterface()" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border: none; padding: 8px 20px; border-radius: 6px; font-size: 14px; font-weight: 600; cursor: pointer;">';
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
        jQuery('#newFieldValue, #newFieldSelectValue, #newFieldTextareaValue').hide();
        
        if (type === 'textarea') {
            jQuery('#newFieldTextareaValue').show();
        } else if (type === 'select') {
            jQuery('#newFieldSelectValue').show();
        } else {
            jQuery('#newFieldValue').show();
            if (type === 'date') {
                jQuery('#newFieldValue').attr('type', 'date');
            } else if (type === 'number') {
                jQuery('#newFieldValue').attr('type', 'number');
            } else if (type === 'email') {
                jQuery('#newFieldValue').attr('type', 'email');
            } else if (type === 'url') {
                jQuery('#newFieldValue').attr('type', 'url');
            } else {
                jQuery('#newFieldValue').attr('type', 'text');
            }
        }
    });
    } // End of initCustomFields

</script>
