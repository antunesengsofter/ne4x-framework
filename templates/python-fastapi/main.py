import uvicorn
from fastapi import FastAPI
from fastapi.middleware.cors import CORSMiddleware
from src.routes.api import router as api_router

app = FastAPI(title="Projetos IA - API Python FastAPI", version="1.0.0")

# Configuração de CORS
app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

@app.get("/")
def read_root():
    return {
        "mensagem": "Bem-vindo ao template Python FastAPI + AI do Hub de Projetos IA",
        "status": "ativo",
        "documentacao": "/docs"
    }

@app.get("/health")
def health_check():
    return {"status": "healthy"}

# Rotas da API
app.include_router(api_router, prefix="/api")

if __name__ == "__main__":
    uvicorn.run("main:app", host="0.0.0.0", port=8000, reload=True)
