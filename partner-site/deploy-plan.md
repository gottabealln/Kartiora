# AWS Deployment Plan & Rollback — partner.kartiora.com

## Environment Status
- AWS CLI credentials are not configured in this local Windows environment; therefore, ready-to-run **CloudFormation** (`partner-site/infra/cloudformation.yaml`), **EC2 Nginx** (`partner-site/infra/nginx-partner.conf`), and a **redeploy script** (`partner-site/infra/deploy.sh`) have been generated without modifying any live AWS resources.

## Option A: S3 + CloudFront + ACM + Route 53 (Recommended Static + Dynamic Hybrid)
1. Verify `partner.kartiora.com` does not already exist in your Route 53 hosted zone for `kartiora.com`.
2. Request a DNS-validated ACM certificate in `us-east-1` for `partner.kartiora.com`.
3. Deploy the strictly additive stack (all resources tagged `Project=kartiora-partner`):
   ```bash
   aws cloudformation deploy --stack-name kartiora-partner-site \
     --template-file partner-site/infra/cloudformation.yaml \
     --parameter-overrides HostedZoneId=<ZONE_ID> AcmCertificateArn=<CERT_ARN>
   ```
4. Sync `/partner-site/` with `./partner-site/infra/deploy.sh <BUCKET> <DIST_ID>`.
5. Verify on the CloudFront default domain first, then confirm `https://partner.kartiora.com/`.
6. **Cost note:** S3 + CloudFront for a static landing page typically costs < \$1–\$3/month under AWS Free Tier / standard traffic.

## Option B: Immediate Hosting on Your Existing AWS EC2 Server (Zero Extra Cost)
1. Add a DNS **A record** `partner` (`partner.kartiora.com`) → `13.201.187.136`.
2. On AWS SSH:
   ```bash
   sudo cp /var/www/kartiora/partner-site/infra/nginx-partner.conf /etc/nginx/sites-available/kartiora-partner
   sudo ln -sf /etc/nginx/sites-available/kartiora-partner /etc/nginx/sites-enabled/kartiora-partner
   sudo nginx -t && sudo systemctl reload nginx
   sudo certbot --nginx -d partner.kartiora.com
   ```

## Rollback (Removes Only Resources Created by This Job)
- **CloudFormation:** Empty the new S3 bucket and run `aws cloudformation delete-stack --stack-name kartiora-partner-site`.
- **EC2 Nginx:** `sudo rm -f /etc/nginx/sites-enabled/kartiora-partner /etc/nginx/sites-available/kartiora-partner && sudo systemctl reload nginx`.
- **Code:** `git checkout pre-partner-separation-20261222`.
