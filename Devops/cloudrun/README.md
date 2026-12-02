# Deploy de Staging no Google Cloud Run

Esta pasta contém o build unificado (`Front-end` + `Back-end` no mesmo container Nginx + PHP-FPM) para rodar em **staging** no **Google Cloud Run**, mantendo cookies de sessão e CSRF do Laravel Sanctum no mesmo domínio (sem bloqueios de cookies de terceiros ou do proxy do Firebase Hosting).

## Pré-requisitos
1. Projeto Google Cloud criado (ex.: `sindicopro-516423`) com faturamento vinculado.
2. Um banco **PostgreSQL** acessível pela internet (ex.: [Neon](https://neon.tech) gratuito ou Cloud SQL).

## Passo a passo no Cloud Shell (`>_` no Console do Google Cloud)

1. Defina o projeto e habilite as APIs necessárias:

```bash
gcloud config set project sindicopro-516423
gcloud services enable run.googleapis.com cloudbuild.googleapis.com artifactregistry.googleapis.com
```

2. Clone o repositório (ou faça upload dos arquivos) e gere uma `APP_KEY`:

```bash
git clone https://github.com/eduardocowacicz/sindicopro.git
cd sindicopro
export APP_KEY="base64:$(openssl rand -base64 32)"
```

3. Faça o build e o deploy no Cloud Run (substituindo as variáveis `DB_*` pelos dados do seu PostgreSQL):

```bash
gcloud builds submit --config=- . <<'EOF'
steps:
  - name: 'gcr.io/cloud-builders/docker'
    args: ['build', '-f', 'Devops/cloudrun/Dockerfile', '-t', 'gcr.io/$PROJECT_ID/sindicopro-staging', '.']
images:
  - 'gcr.io/$PROJECT_ID/sindicopro-staging'
EOF

gcloud run deploy sindicopro-staging \
  --image gcr.io/sindicopro-516423/sindicopro-staging \
  --region southamerica-east1 \
  --platform managed \
  --allow-unauthenticated \
  --port 8080 \
  --memory 512Mi \
  --set-env-vars "APP_NAME=SindicoPro,APP_ENV=staging,APP_DEBUG=false,APP_KEY=${APP_KEY},DB_CONNECTION=pgsql,DB_HOST=SEU_HOST_PG,DB_PORT=5432,DB_DATABASE=sindicopro,DB_USERNAME=SEU_USER,DB_PASSWORD=SUA_SENHA,SESSION_DRIVER=sindicopro_database,SESSION_SECURE_COOKIE=true,QUEUE_CONNECTION=sync,CACHE_STORE=file,FILESYSTEM_DISK=local,STAGING_ADMIN_EMAIL=sindico@pro.com,STAGING_ADMIN_PASSWORD=123"
```

4. Após o deploy retornar a URL (`https://sindicopro-staging-xxxx.a.run.app`), atualize `APP_URL`, `FRONTEND_URL` e `SANCTUM_STATEFUL_DOMAINS`:

```bash
SERVICE_URL=$(gcloud run services describe sindicopro-staging --region southamerica-east1 --format='value(status.url)')
SERVICE_HOST=${SERVICE_URL#https://}

gcloud run services update sindicopro-staging \
  --region southamerica-east1 \
  --update-env-vars "APP_URL=${SERVICE_URL},FRONTEND_URL=${SERVICE_URL},SANCTUM_STATEFUL_DOMAINS=${SERVICE_HOST}"
```

## Credenciais de Staging
- **E-mail:** `sindico@pro.com`
- **Senha:** `123` (apenas o usuário Síndico é criado pelo `StagingSeeder`).
