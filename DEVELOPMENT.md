# CodeIgniter 4 Development Setup

This is a CodeIgniter 4 project set up for development.

## Quick Start

### Running the Development Server
```bash
php spark serve
```
The application will be available at: http://localhost:8080

### Useful Commands

#### Generate Components
```bash
# Create a new controller
php spark make:controller MyController

# Create a new model
php spark make:model MyModel

# Create a new migration
php spark make:migration create_users_table

# Create a new entity
php spark make:entity User
```

#### Database Operations
```bash
# Run migrations
php spark migrate

# Rollback migrations
php spark migrate:rollback

# Seed database
php spark db:seed MySeeder
```

#### Testing
```bash
# Run all tests
php spark test

# Run specific test
php spark test Tests/Unit/MyTest
```

### Project Structure
- `app/` - Application source code
- `app/Controllers/` - Controllers
- `app/Models/` - Models
- `app/Views/` - Views/Templates
- `app/Config/` - Configuration files
- `public/` - Web accessible files (CSS, JS, images)
- `writable/` - Writable directories (logs, cache, uploads)

### Environment Configuration
- Copy `env` to `.env` for local configuration
- Set `CI_ENVIRONMENT = development` for development mode
- Configure database settings in `.env` file

### VS Code Tasks
Use Ctrl+Shift+P and search for "Tasks: Run Task" to access:
- Start CI4 Server
- Run Tests
- Make Controller
- Make Model
- Database Migration

## Development Tips
1. Enable debugging by setting `CI_ENVIRONMENT = development` in `.env`
2. Check logs in `writable/logs/` for troubleshooting
3. Use `spark` command for code generation and utilities
4. Follow PSR-4 autoloading standards for custom classes