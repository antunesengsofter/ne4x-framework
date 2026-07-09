from fastapi import APIRouter

router = APIRouter()

@router.get("/projetos")
def list_projetos():
    return [
        {
            "id": 1, 
            "nome": "Assistente Virtual IA", 
            "descricao": "Chatbot inteligente usando LLM",
            "status": "desenvolvimento"
        },
        {
            "id": 2, 
            "nome": "Classificador de Imagens", 
            "descricao": "Visão computacional com PyTorch",
            "status": "planejado"
        }
    ]

@router.post("/projetos")
def create_projeto(projeto: dict):
    return {
        "mensagem": "Projeto adicionado com sucesso ao hub!", 
        "projeto": projeto
    }
