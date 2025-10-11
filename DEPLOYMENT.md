Continuous Deployment (GitLab CI)

This project includes a `deploy_production` job in `.gitlab-ci.yml` that syncs the repository to a production server using SSH+rsync and runs optional post-deploy artisan commands.

How it works
- The `deploy_production` job runs only on the `main` branch after tests pass.
- It uses `rsync` to copy files to the remote host and then runs `php artisan migrate --force` and `php artisan cache:clear` on the server.

Required GitLab CI/CD variables (set these in your project's Settings → CI / CD → Variables):
- SSH_PRIVATE_KEY: (protected) The private SSH key used to connect to your server. The corresponding public key must be added to the remote server's `~/.ssh/authorized_keys` for the deploy user.
- DEPLOY_HOST: Example: `1.2.3.4` or `example.com`
- DEPLOY_USER: Example: `www-data` or `deployer`
- DEPLOY_PATH: Absolute path on server where the app should be deployed, e.g. `/var/www/confessy`
- DEPLOY_URL: Public URL of the production site (used by GitLab Environments)

Recommended additional settings:
- Mark variables as "Protected" if you only want deploys from protected branches (e.g. `main`) to run.
- Add `SSH_PRIVATE_KEY` as "Masked" if you want it hidden in job logs.

Server setup (one-time):
1. On your server, create the deploy user (if needed) and ensure this user owns the `DEPLOY_PATH`:
   sudo useradd -m deployer
   sudo mkdir -p /var/www/confessy
   sudo chown deployer:deployer /var/www/confessy
2. Add the public key (the counterpart of `SSH_PRIVATE_KEY`) to `/home/deployer/.ssh/authorized_keys`.
3. Ensure PHP, Composer, and necessary extensions are installed on the server for your Laravel app.

Notes and caveats:
- This is a simple rsync-based deployment. For zero-downtime deploys or more advanced workflows consider using a tool like Envoy, Deployer, or container-based deploys.
- The `rsync` excludes `vendor` and `node_modules` so Composer and npm should be installed/run on the server or use built assets/artifact strategies.
- Adjust the post-deploy SSH command (migrate, queue:restart, etc.) to your needs.

Troubleshooting common errors
-----------------------------

- "ssh: Could not resolve hostname : Name does not resolve" or rsync showing "connection unexpectedly closed":
   - This usually means `DEPLOY_HOST` is empty or incorrect in your GitLab CI variables. The deploy job attempts to run `rsync` to `$DEPLOY_USER@$DEPLOY_HOST` — if `DEPLOY_HOST` is blank the command becomes `rsync ... user@:$DEPLOY_PATH` which causes the error you saw.
   - Verify in your project's Settings → CI / CD → Variables that `DEPLOY_HOST` is set to a resolvable hostname or IP address (for example `1.2.3.4` or `example.com`). Do not include protocols (no `http://`) and do not add surrounding quotes.
   - Ensure `SSH_PRIVATE_KEY`, `DEPLOY_USER`, and `DEPLOY_PATH` are also set. The CI job will now fail early with a clear error if any required variable is missing.

- DNS or firewall block errors:
   - If `DEPLOY_HOST` is a hostname, ensure the GitLab runner can resolve it (try nslookup/dig from the runner host). If it cannot, either use the server IP address or fix DNS settings.
   - If name resolution works but SSH fails, check that the runner has network access to the server's SSH port (22) and that the server's firewall allows the runner's IP.

- ssh-keyscan warnings:
   - The CI job uses `ssh-keyscan` to add the host key to `known_hosts`. If that step fails, the job will continue but you'll see a warning. If your server blocks port 22 you may need to run ssh-keyscan from a machine that can reach the server and paste the host key into the CI variable `KNOWN_HOSTS` and modify the CI script to use it.
