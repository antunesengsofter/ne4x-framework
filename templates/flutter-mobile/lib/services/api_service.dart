import 'dart:convert';
import 'package:http/http.dart' as http;
import '../models/project.dart';

class ApiService {
  final String baseUrl = 'http://localhost:8000/api';

  Future<List<Project>> fetchProjects() async {
    try {
      // Simulação de chamada HTTP
      await Future.delayed(const Duration(seconds: 1));
      return [
        Project(
          id: '1', 
          name: 'Chatbot Local', 
          description: 'Chatbot básico para negócios', 
          status: 'Ativo'
        ),
        Project(
          id: '2', 
          name: 'Análise de Sentimento', 
          description: 'Classificador de sentimento textual', 
          status: 'Inativo'
        ),
      ];
    } catch (e) {
      throw Exception('Erro ao carregar projetos: $e');
    }
  }
}
