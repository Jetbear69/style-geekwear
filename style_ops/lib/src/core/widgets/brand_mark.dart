import 'package:flutter/material.dart';

/// Icono oficial de la app (el mismo de la launcher icon).
///
/// Se usa en el login, el splash, la barra de navegación y el asistente
/// para mantener una sola identidad visual.
class BrandMark extends StatelessWidget {
  const BrandMark({super.key, this.size = 40, this.radius = 12});

  final double size;
  final double radius;

  @override
  Widget build(BuildContext context) {
    return ClipRRect(
      borderRadius: BorderRadius.circular(radius),
      child: Image.asset(
        'assets/branding/app_icon.png',
        width: size,
        height: size,
        fit: BoxFit.cover,
        filterQuality: FilterQuality.high,
      ),
    );
  }
}
