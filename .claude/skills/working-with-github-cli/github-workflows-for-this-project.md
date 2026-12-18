# GitHub Workflows for This Project

## Branching Model

```
master (production deploys via SFTP)
  ↑ merge
develop (staging deploys via SFTP, CI runs here)
  ↑ merge PRs
feature/*, bugfix/*, <issue-number>-* (working branches)
```

- `develop` is the main integration branch
- `master` is production — only merged from `develop` via release process
- Feature branches are created from `develop` and PR'd back to `develop`

## Typical Feature Branch Workflow

```bash
# 1. Create a branch from develop
git checkout develop
git pull origin develop
git checkout -b feature/123-add-new-thing

# 2. Do your work, commit
git add specific-files
git commit -m "Add new thing"

# 3. Push and create PR
git push -u origin feature/123-add-new-thing
gh pr create --base develop --title "Add new thing" --body "Closes #123"

# 4. Check CI passes
gh pr checks

# 5. After review, merge
gh pr merge --squash --delete-branch
```

## Reviewing a Colleague's PR

```bash
# 1. Check out their PR
gh pr checkout 456

# 2. Test locally
ddev start
ddev composer install
ddev craft up

# 3. Review
gh pr review 456 --approve
# or
gh pr review 456 --request-changes --body "Please update X"
```

## CI Pipeline Details

**File**: `.github/workflows/ci.yml`

**Triggers**:
- Push to `develop`
- All pull requests
- Manual dispatch (`workflow_dispatch`)

**What it runs**:
- Reusable workflow from `statikbe/.github`
- Job: `ecs` (Easy Coding Standard — PHP code style)
- PHP 8.4, Craft 5

**Concurrency**: Grouped by ref, cancels in-progress runs on same branch.

## Deployment

| Workflow | Runs on | What it does |
| --- | --- | --- |
| `staging.yml` | push to `develop` | Builds the frontend, uploads everything via SFTP, then runs `composer install` and `craft up` on the server |
| `main.yml` | push to `master` | The same for production |
| `demo.yml` | push to `demo` | Deploys the demo site |
| `deploy-rectangle.yml` | push to `Rectangle` | Deploys the testing site with Deployer. Temporary: remove it when `Rectangle` is merged |

The SFTP deploy deletes files on the server that aren't in the repo, except `.env`, `vendor`, `storage/`, uploads and generated images.

## Other Workflows

| Workflow | Runs on | What it does |
| --- | --- | --- |
| `docs.yml` | push to `develop` or `master` | Builds the VitePress docs (`docs/`) and publishes them on GitHub Pages |
| `clint-update-index.yml` | PRs and pushes that touch `clint/updates/`, `clint/src/`, `clint/package.json` or `frontend/.clint-applied` | Validates the Clint update folders |
| `clint-publish-updates.yml` | push to `develop` that touches `clint/updates/` or `frontend/` | Publishes the updates to the `clint-updates` branch, with the generated `index.json` |

GitHub requires no status checks before a merge, so check them yourself with `gh pr checks`.

## Git Hooks (Local)

The project includes local git hooks in `.githooks/` (switched on by `yarn start` in `frontend/`):

**post-merge** (runs after `git pull`):
- `ddev composer install` if `composer.json` or `composer.lock` changed
- `yarn install` in `frontend/` if `frontend/package.json` or `frontend/yarn.lock` changed
- A frontend build (`yarn dev`) if anything in `frontend/` changed
- `ddev craft up` if `config/project/project.yaml` changed

**pre-push**:
- Runs `ddev craft up` if `config/project/project.yaml` has changed

## Commit Message Conventions

Based on recent history, the project uses descriptive commit messages:
- `Craft 5.9.4` — version update commits
- `Fix typo in README build instructions` — descriptive fix messages
- PRs are merged with standard merge commits (not squash by default)
