# GitHub Copilot Instructions for PSB Laravel

Welcome to the PSB Laravel project. To ensure consistency across all AI tools and developers, we maintain a central source of truth for all project conventions.

**CRITICAL RULE:**
Before suggesting large code blocks, refactoring, or architecting new features, you MUST consider the rules defined in the `AGENTS.md` file located in the root directory of this project.

The `AGENTS.md` file contains specifics about:
- Laravel conventions used in this project (e.g., using `$guarded` instead of `$fillable`)
- The Service layer pattern for business logic
- The dynamic biodata and point selection systems
- Role and Jenjang management

Always align your code completions and chat suggestions with the rules outlined in `AGENTS.md`.
