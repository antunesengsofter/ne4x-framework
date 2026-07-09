import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../models/project.dart';
import '../services/api_service.dart';

final apiServiceProvider = Provider((ref) => ApiService());

final projectProvider = StateNotifierProvider<ProjectNotifier, List<Project>>((ref) {
  final api = ref.watch(apiServiceProvider);
  return ProjectNotifier(api);
});

class ProjectNotifier extends StateNotifier<List<Project>> {
  final ApiService _apiService;

  ProjectNotifier(this._apiService) : super([]) {
    _loadProjects();
  }

  Future<void> _loadProjects() async {
    try {
      state = await _apiService.fetchProjects();
    } catch (e) {
      state = [];
    }
  }
}
