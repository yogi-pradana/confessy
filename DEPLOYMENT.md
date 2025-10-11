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
