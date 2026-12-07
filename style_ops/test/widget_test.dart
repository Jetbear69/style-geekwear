import 'package:flutter/material.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:style_ops/src/core/theme/app_theme.dart';
import 'package:style_ops/src/widgets/common_widgets.dart';

void main() {
  testWidgets('muestra un estado con su etiqueta', (tester) async {
    await tester.pumpWidget(
      MaterialApp(
        theme: AppTheme.light(),
        home: const Scaffold(
          body: StatusChip(
            label: 'Pagado',
            color: AppColors.green,
          ),
        ),
      ),
    );

    expect(find.text('Pagado'), findsOneWidget);
  });
}
