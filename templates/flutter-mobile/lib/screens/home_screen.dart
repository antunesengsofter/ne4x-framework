import 'package:flutter/material';
import 'package:flutter_riverpod/flutter_riverpod.dart';
import '../providers/project_provider.dart';
import '../widgets/app_card.dart';

class HomeScreen extends ConsumerWidget {
  const HomeScreen({super.key});

  @override
  Widget build(BuildContext context, WidgetRef ref) {
    final projects = ref.watch(projectProvider);

    return Scaffold(
      appBar: AppBar(
        title: const Text('Projetos IA - Hub'),
        backgroundColor: Theme.of(context).colorScheme.inversePrimary,
      ),
      body: Padding(
        padding: const EdgeInsets.all(16.0),
        child: projects.isEmpty
            ? const Center(child: CircularProgressIndicator())
            : ListView.builder(
                itemCount: projects.length,
                itemBuilder: (context, index) {
                  final proj = projects[index];
                  return AppCard(
                    title: proj.name,
                    description: proj.description,
                    tag: proj.status,
                  );
                },
              ),
      ),
    );
  }
}
