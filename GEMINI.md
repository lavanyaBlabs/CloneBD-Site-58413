# Workspace Rules: CloneBD

## Core Guidelines & Bug Prevention
- **Strictly Follow Bug Prevention Skill**: Always check and follow [`.agents/skills/bug-prevention/SKILL.md`](./.agents/skills/bug-prevention/SKILL.md) before writing or editing code.

### ⚡ Non-Negotiable Rules
1. **Two-Way Data Sync (Local <-> Live BD Site)**:
   - Local site changes MUST automatically update Local DB and auto-reflect in Live BD site.
   - Live BD site changes MUST update Live DB and auto-reflect in Local DB & Local site.
   - Never implement one-sided backend logic; both ends must stay in sync.
2. **No Hardcoding in JavaScript (Dynamic API Fetching Only)**:
   - NEVER hardcode dummy data, mock JSON, static lists, IDs, or fake dropdown arrays in JavaScript.
   - All UI data must be fetched dynamically from backend APIs/Database.
   - If an endpoint does not exist, build the proper backend PHP API instead of hardcoding JS.
3. **Response Time & Performance**:
   - Backend response times must be fast. Never write blocking sequential cURL loops that cause long waits or timeouts.
   - Keep cURL timeouts lean and optimize DB queries (batch processing, no N+1 queries).
4. **Preserve Existing Working Code**:
   - Do not overwrite, break, or delete working features or configurations.
   - Verify PHP syntax, DB queries, and JSON responses before finishing any turn.
