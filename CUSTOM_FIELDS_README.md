# Custom Fields Feature - Leantime

## Overview
The Custom Fields feature allows users to add custom data fields to various entities (tickets, projects, etc.) in Leantime. This feature provides flexibility to track additional information beyond the standard fields.

## Features

### ✅ Implemented
- **Create New Custom Fields**: Add completely new custom fields with various types
- **Field Types Supported**: text, number, select, date, textarea, email, url, checkbox, radio, datetime
- **Add Existing Fields**: Add pre-defined custom fields to entities
- **Field Values**: Save and retrieve custom field values
- **Field Management**: Remove fields from entities
- **Modern UI**: Beautiful, responsive interface with animations

### 🔄 In Progress
- **Field Templates**: Reusable field configurations
- **Global Field Management**: Admin interface for managing all custom fields
- **Field Validation**: Custom validation rules
- **Field Reordering**: Drag and drop field ordering

### 📋 Planned
- **Field Dependencies**: Conditional field display
- **Field Import/Export**: Bulk field management
- **Field Analytics**: Usage statistics and reporting
- **API Integration**: REST API for custom fields

## Database Setup

### 1. Run Migration
Execute the SQL migration file to create the required tables:

```bash
mysql -u your_username -p your_database < database/custom_fields_migration.sql
```

### 2. Tables Created
- `zp_custom_fields` - Field definitions
- `zp_custom_field_values` - Field values for entities

### 3. Sample Data
The migration includes sample custom fields for tickets:
- Priority (select: Low, Medium, High, Critical)
- Department (text)
- Estimated Hours (number)
- Due Date (date)
- Tags (text)

## Usage

### Adding Custom Fields to Tickets

#### Method 1: Add New Field
1. Open a ticket
2. Scroll to "Custom Fields" section
3. Click "Add New" button
4. Select field type
5. Enter field label and initial value
6. Click "Add"

#### Method 2: Add Existing Field
1. Open a ticket
2. Scroll to "Custom Fields" section
3. Click "Add Existing" button (if available fields exist)
4. Select desired fields from the grid
5. Click "Add Selected Fields"

### Field Types

| Type | Description | Input Control |
|------|-------------|---------------|
| text | Single line text | Text input |
| number | Numeric value | Number input |
| select | Dropdown selection | Select dropdown |
| date | Date picker | Date input |
| textarea | Multi-line text | Textarea |
| email | Email address | Email input with validation |
| url | Website URL | URL input |
| checkbox | Multiple selection | Checkbox group |
| radio | Single selection | Radio button group |
| datetime | Date and time | Datetime-local input |

### Managing Fields

#### Remove Field from Entity
- Click the trash icon next to any custom field
- Confirm removal
- Field is removed from the ticket but preserved in the system

#### Edit Field Values
- Simply change the value in the input field
- Save the ticket to persist changes

## Technical Implementation

### Service Layer
- **Customfields Service**: Core business logic for field management
- **Methods**:
  - `getFieldsByEntityType()` - Get all fields for an entity type
  - `getFieldsByEntity()` - Get fields with values for a specific entity
  - `getAvailableFieldsForEntity()` - Get fields not yet assigned
  - `addFieldToEntity()` - Add existing field to entity
  - `removeFieldFromEntity()` - Remove field from entity
  - `saveFieldValues()` - Save field values
  - `createField()` - Create new field definition

### Models
- **CustomField**: Field definition model
- **CustomFieldValue**: Field value model

### Controllers
- **ShowTicket**: Handles custom field operations for tickets
- **CustomFields**: (Future) Global field management

### Views
- **ticketDetails.sub.php**: Custom fields interface for tickets
- **customFields.php**: (Future) Global field management interface

## Configuration

### Field Options
For select/radio/checkbox fields, options are stored as JSON:
```json
["Option 1", "Option 2", "Option 3"]
```

### Validation Rules
Custom validation rules can be defined (future feature):
```json
{
  "min_length": 3,
  "max_length": 100,
  "pattern": "^[a-zA-Z0-9\\s]+$"
}
```

### Field Properties
- **name**: Internal field identifier
- **label**: Display name for the field
- **description**: Field description/tooltip
- **field_type**: Type of input control
- **required**: Whether field is mandatory
- **sort_order**: Display order
- **entity_type**: Which entities can use this field
- **status**: active/inactive/deleted
- **options**: Available choices for select fields
- **default_value**: Default field value
- **placeholder**: Input placeholder text

## Troubleshooting

### Common Issues

#### 1. Fields Not Showing
- Check if database tables exist
- Verify field status is 'active'
- Check entity_type matches

#### 2. Values Not Saving
- Ensure form has proper name attributes
- Check database permissions
- Verify field exists in database

#### 3. "Add Existing" Button Missing
- No available fields exist for the entity type
- All fields are already assigned to the entity

#### 4. Field Values Not Loading
- Check if `getFieldValues()` returns data
- Verify field value table has records
- Check entity ID and type parameters

### Debug Steps
1. Check browser console for JavaScript errors
2. Verify database connection and permissions
3. Check PHP error logs
4. Validate form submission data
5. Test database queries directly

## Future Enhancements

### Phase 2 (Next Release)
- Global field management interface
- Field templates and cloning
- Advanced validation rules
- Field dependencies

### Phase 3 (Future)
- Bulk field operations
- Field analytics and reporting
- API endpoints
- Field import/export

### Phase 4 (Long-term)
- Conditional field display
- Field workflows
- Integration with other modules
- Advanced field types (file upload, rich text)

## Contributing

### Development Setup
1. Clone the repository
2. Run database migration
3. Test with sample data
4. Follow coding standards

### Testing
- Test field creation and editing
- Verify value persistence
- Test field removal
- Validate form submissions

### Code Standards
- Follow PSR-12 coding standards
- Add proper error handling
- Include unit tests
- Document new methods

## Support

For issues and questions:
1. Check this documentation
2. Review troubleshooting section
3. Search existing issues
4. Create new issue with details

## License

This feature is part of Leantime and follows the same license terms.