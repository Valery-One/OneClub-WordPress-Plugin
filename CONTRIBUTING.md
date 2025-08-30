# Contributing to OneClub WordPress Membership Plugin

Thank you for your interest in contributing to OneClub! This document provides guidelines and information for contributors.

## 🌟 Getting Started

### Development Setup

1. **Clone the repository**
   ```bash
   git clone <repository-url>
   cd OneClub
   ```

2. **Create a feature branch from dev**
   ```bash
   git checkout dev
   git pull origin dev
   git checkout -b feature/your-feature-name
   ```

3. **Set up development environment**
   - WordPress 5.0+ with WooCommerce
   - PHP 7.4+ development server
   - MySQL 5.7+ database

## 🔄 Branch Strategy

### Branch Structure
- **`main`** - Production-ready code, stable releases
- **`dev`** - Development branch, all features merge here first
- **`feature/*`** - Feature development branches
- **`hotfix/*`** - Critical bug fixes for production
- **`release/*`** - Release preparation branches

### Workflow
1. Create feature branches from `dev`
2. Develop and test your feature
3. Submit pull request to `dev` branch
4. After review and testing, `dev` merges to `main`
5. Create releases from `main` branch

```mermaid
graph LR
    A[main] --> B[dev]
    B --> C[feature/points-system]
    B --> D[feature/admin-ui]
    C --> B
    D --> B
    B --> A
```

## 📝 Coding Standards

### WordPress Coding Standards
- Follow [WordPress Coding Standards](https://developer.wordpress.org/coding-standards/)
- Use WordPress naming conventions
- Implement proper sanitization and validation
- Include proper documentation blocks

### PHP Standards
```php
<?php
/**
 * Class description
 *
 * @package Club_Membership
 * @since 1.0.0
 */
class Club_Membership_Example {
    
    /**
     * Method description
     *
     * @param string $param Description
     * @return bool Success status
     */
    public function example_method($param) {
        // Method implementation
        return true;
    }
}
```

### JavaScript Standards
```javascript
/**
 * Function description
 * @param {Object} options - Configuration options
 * @returns {boolean} Success status
 */
function exampleFunction(options) {
    // Use jQuery for consistency
    jQuery(document).ready(function($) {
        // Implementation
    });
}
```

### CSS Standards
```css
/* Use BEM methodology */
.club-component {}
.club-component__element {}
.club-component--modifier {}

/* Mobile-first approach */
.club-component {
    /* Base styles */
}

@media (min-width: 768px) {
    .club-component {
        /* Tablet styles */
    }
}
```

## 🚀 Development Guidelines

### Feature Development
1. **Start with an issue** - Create or reference an existing issue
2. **Write tests** - Include unit tests for new functionality
3. **Update documentation** - Update README.md and inline comments
4. **Security review** - Ensure proper sanitization and validation

### Database Changes
- Always use WordPress dbDelta() for table creation
- Include upgrade routines for schema changes
- Test with existing data migration

### API Changes
- Maintain backward compatibility
- Version your API endpoints
- Document all changes in README.md

## 🧪 Testing

### Manual Testing Checklist
- [ ] Plugin activation/deactivation
- [ ] Database table creation
- [ ] Form validation and submission
- [ ] Points calculation accuracy
- [ ] Birthday discount functionality
- [ ] Admin interface operations
- [ ] Mobile responsiveness
- [ ] Cross-browser compatibility

### Test Environment Setup
```php
// Test configuration
define('WP_DEBUG', true);
define('WP_DEBUG_LOG', true);
define('SCRIPT_DEBUG', true);

// Test with different WordPress versions
// Test with various PHP versions (7.4, 8.0, 8.1)
// Test with different WooCommerce versions
```

## 📋 Pull Request Process

### Before Submitting
1. **Sync with dev branch**
   ```bash
   git checkout dev
   git pull origin dev
   git checkout feature/your-feature
   git merge dev
   ```

2. **Test thoroughly**
   - Manual testing on clean WordPress installation
   - Check for PHP errors and warnings
   - Validate HTML/CSS
   - Test JavaScript functionality

3. **Update documentation**
   - Update README.md if needed
   - Add inline code comments
   - Update version numbers if applicable

### Pull Request Template
```markdown
## Description
Brief description of the changes

## Type of Change
- [ ] Bug fix (non-breaking change)
- [ ] New feature (non-breaking change)
- [ ] Breaking change (fix or feature that would cause existing functionality to change)
- [ ] Documentation update

## Testing
- [ ] Manual testing completed
- [ ] All existing functionality verified
- [ ] New functionality tested

## Screenshots (if applicable)
Add screenshots to help explain your changes

## Checklist
- [ ] Code follows WordPress coding standards
- [ ] Self-review completed
- [ ] Documentation updated
- [ ] No console errors
```

## 🐛 Bug Reports

### Issue Template
```markdown
**Bug Description**
A clear and concise description of the bug

**To Reproduce**
Steps to reproduce the behavior:
1. Go to '...'
2. Click on '....'
3. Scroll down to '....'
4. See error

**Expected Behavior**
What you expected to happen

**Screenshots**
If applicable, add screenshots

**Environment**
- WordPress Version: [e.g. 6.0]
- WooCommerce Version: [e.g. 7.0]
- PHP Version: [e.g. 7.4]
- Browser: [e.g. Chrome 91]

**Additional Context**
Any other context about the problem
```

## 🎯 Feature Requests

### Feature Request Template
```markdown
**Feature Description**
A clear and concise description of the feature

**Problem Statement**
What problem does this feature solve?

**Proposed Solution**
Describe the solution you'd like

**Alternatives Considered**
Alternative solutions you've considered

**Additional Context**
Any other context, screenshots, or mockups
```

## 🔒 Security

### Security Guidelines
- Always sanitize input data
- Use nonce verification for forms
- Implement proper capability checks
- Use prepared statements for database queries
- Validate and escape output data

### Reporting Security Issues
Please report security vulnerabilities privately through:
- Email: security@example.com
- Do not create public issues for security problems

## 📚 Resources

### WordPress Development
- [WordPress Developer Handbook](https://developer.wordpress.org/)
- [WordPress Coding Standards](https://developer.wordpress.org/coding-standards/)
- [WordPress Plugin API](https://codex.wordpress.org/Plugin_API)

### WooCommerce Development
- [WooCommerce Developer Resources](https://woocommerce.github.io/code-reference/)
- [WooCommerce Extension Development](https://woocommerce.com/document/create-a-plugin/)

### Tools
- [WordPress CLI](https://wp-cli.org/)
- [PHP_CodeSniffer with WordPress rules](https://github.com/WordPress/WordPress-Coding-Standards)
- [PHPUnit for WordPress](https://make.wordpress.org/core/handbook/testing/automated-testing/phpunit/)

## 📞 Getting Help

### Communication Channels
- **Issues**: Use GitHub issues for bug reports and feature requests
- **Discussions**: Use GitHub discussions for questions and ideas
- **Email**: contact@example.com for direct communication

### Response Times
- Bug reports: 2-3 business days
- Feature requests: 1 week
- Pull requests: 3-5 business days
- Security issues: 24 hours

Thank you for contributing to OneClub! 🚀