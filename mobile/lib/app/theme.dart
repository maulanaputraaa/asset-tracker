import 'package:material_ui/material_ui.dart';

import 'palette.dart';

export 'palette.dart';

const _radiusMd = 5.0;
const _radiusLg = 6.0;

/// Tema terang (default) atau gelap mengikuti token web.
ThemeData appTheme([Brightness brightness = Brightness.light]) {
  final dark = brightness == Brightness.dark;
  final p = dark ? AppPalette.dark : AppPalette.light;

  final scheme = ColorScheme(
    brightness: brightness,
    primary: p.primary,
    onPrimary: p.primaryForeground,
    secondary: p.secondary,
    onSecondary: p.secondaryForeground,
    error: p.destructive,
    onError: dark ? p.background : AppColors.primaryForeground,
    surface: p.background,
    onSurface: p.foreground,
    surfaceContainerLowest: p.card,
    surfaceContainerLow: p.card,
    surfaceContainer: p.muted,
    surfaceContainerHigh: p.secondary,
    surfaceContainerHighest: p.accent,
    outline: p.border,
    outlineVariant: p.border,
    onSurfaceVariant: p.mutedForeground,
  );

  final base = (dark ? Typography.material2021().white : Typography.material2021().black).apply(
    fontFamily: plexSans,
    bodyColor: p.foreground,
    displayColor: p.foreground,
  );

  return ThemeData(
    useMaterial3: true,
    brightness: brightness,
    colorScheme: scheme,
    fontFamily: plexSans,
    scaffoldBackgroundColor: p.background,
    canvasColor: p.background,
    extensions: [p],
    textTheme: base.copyWith(
      headlineSmall: base.headlineSmall?.copyWith(fontSize: 24, fontWeight: FontWeight.w600, letterSpacing: -0.3),
      titleLarge: base.titleLarge?.copyWith(fontSize: 20, fontWeight: FontWeight.w600, letterSpacing: -0.2),
      titleMedium: base.titleMedium?.copyWith(fontSize: 15, fontWeight: FontWeight.w600),
      bodyMedium: base.bodyMedium?.copyWith(fontSize: 14),
      bodySmall: base.bodySmall?.copyWith(fontSize: 12, color: p.mutedForeground),
      labelLarge: base.labelLarge?.copyWith(fontSize: 14, fontWeight: FontWeight.w500),
    ),
    appBarTheme: AppBarThemeData(
      backgroundColor: p.background,
      foregroundColor: p.foreground,
      surfaceTintColor: Colors.transparent,
      elevation: 0,
      scrolledUnderElevation: 0,
      centerTitle: false,
      titleSpacing: 16,
      toolbarHeight: 56,
      titleTextStyle: TextStyle(fontFamily: plexMono, fontSize: 12, fontWeight: FontWeight.w400, color: p.foreground),
      iconTheme: IconThemeData(color: p.mutedForeground, size: 20),
      actionsIconTheme: IconThemeData(color: p.mutedForeground, size: 20),
      shape: Border(bottom: BorderSide(color: p.border)),
    ),
    cardTheme: CardThemeData(
      color: p.card,
      surfaceTintColor: Colors.transparent,
      elevation: 0,
      margin: EdgeInsets.zero,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(_radiusLg),
        side: BorderSide(color: p.border),
      ),
    ),
    inputDecorationTheme: InputDecorationThemeData(
      filled: true,
      fillColor: p.card,
      isDense: true,
      contentPadding: const EdgeInsets.symmetric(horizontal: 12, vertical: 12),
      hintStyle: TextStyle(fontFamily: plexSans, fontSize: 14, color: p.mutedForeground),
      labelStyle: TextStyle(fontFamily: plexMono, fontSize: 11, letterSpacing: 0.8, color: p.mutedForeground),
      floatingLabelStyle: TextStyle(fontFamily: plexMono, fontSize: 11, letterSpacing: 0.8, color: p.primary),
      errorStyle: TextStyle(fontFamily: plexSans, fontSize: 12, color: p.destructive),
      border: _outline(p.input),
      enabledBorder: _outline(p.input),
      focusedBorder: _outline(p.primary, 1.6),
      errorBorder: _outline(p.destructive),
      focusedErrorBorder: _outline(p.destructive, 1.6),
      disabledBorder: _outline(p.border),
    ),
    filledButtonTheme: FilledButtonThemeData(
      style: ButtonStyle(
        backgroundColor: WidgetStateProperty.resolveWith(
          (s) => s.contains(WidgetState.disabled) ? p.primary.withValues(alpha: 0.5) : p.primary,
        ),
        foregroundColor: WidgetStatePropertyAll(p.primaryForeground),
        elevation: const WidgetStatePropertyAll(0),
        minimumSize: const WidgetStatePropertyAll(Size(0, 40)),
        padding: const WidgetStatePropertyAll(EdgeInsets.symmetric(horizontal: 14)),
        shape: WidgetStatePropertyAll(RoundedRectangleBorder(borderRadius: BorderRadius.circular(_radiusMd))),
        textStyle: const WidgetStatePropertyAll(TextStyle(fontFamily: plexSans, fontSize: 14, fontWeight: FontWeight.w500)),
      ),
    ),
    outlinedButtonTheme: OutlinedButtonThemeData(
      style: ButtonStyle(
        backgroundColor: WidgetStatePropertyAll(p.background),
        foregroundColor: WidgetStatePropertyAll(p.foreground),
        elevation: const WidgetStatePropertyAll(0),
        minimumSize: const WidgetStatePropertyAll(Size(0, 40)),
        padding: const WidgetStatePropertyAll(EdgeInsets.symmetric(horizontal: 14)),
        side: WidgetStatePropertyAll(BorderSide(color: p.border)),
        shape: WidgetStatePropertyAll(RoundedRectangleBorder(borderRadius: BorderRadius.circular(_radiusMd))),
        textStyle: const WidgetStatePropertyAll(TextStyle(fontFamily: plexSans, fontSize: 14, fontWeight: FontWeight.w500)),
      ),
    ),
    textButtonTheme: TextButtonThemeData(
      style: ButtonStyle(
        foregroundColor: WidgetStatePropertyAll(p.primary),
        shape: WidgetStatePropertyAll(RoundedRectangleBorder(borderRadius: BorderRadius.circular(_radiusMd))),
        textStyle: const WidgetStatePropertyAll(TextStyle(fontFamily: plexSans, fontSize: 14, fontWeight: FontWeight.w500)),
      ),
    ),
    iconButtonTheme: IconButtonThemeData(
      style: ButtonStyle(
        foregroundColor: WidgetStatePropertyAll(p.mutedForeground),
        shape: WidgetStatePropertyAll(RoundedRectangleBorder(borderRadius: BorderRadius.circular(_radiusMd))),
      ),
    ),
    dividerTheme: DividerThemeData(color: p.border, thickness: 1, space: 1),
    dialogTheme: DialogThemeData(
      backgroundColor: p.card,
      surfaceTintColor: Colors.transparent,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(_radiusLg)),
      titleTextStyle: TextStyle(fontFamily: plexSans, fontSize: 16, fontWeight: FontWeight.w600, color: p.foreground),
      contentTextStyle: TextStyle(fontFamily: plexSans, fontSize: 14, color: p.mutedForeground),
    ),
    snackBarTheme: SnackBarThemeData(
      backgroundColor: dark ? p.accent : p.foreground,
      contentTextStyle: TextStyle(fontFamily: plexSans, fontSize: 13, color: dark ? p.foreground : p.card),
      behavior: SnackBarBehavior.floating,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(_radiusMd)),
    ),
    progressIndicatorTheme: ProgressIndicatorThemeData(color: p.primary),
    dropdownMenuTheme: DropdownMenuThemeData(
      menuStyle: MenuStyle(
        backgroundColor: WidgetStatePropertyAll(p.card),
        surfaceTintColor: const WidgetStatePropertyAll(Colors.transparent),
      ),
    ),
  );
}

OutlineInputBorder _outline(Color color, [double width = 1]) => OutlineInputBorder(
  borderRadius: BorderRadius.circular(_radiusMd),
  borderSide: BorderSide(color: color, width: width),
);

/// Gaya teks label mono kecil ala web (`font-mono text-[11px] uppercase tracking-wider`).
TextStyle monoLabelStyleOf(BuildContext context) => TextStyle(
  fontFamily: plexMono,
  fontSize: 11,
  letterSpacing: 0.8,
  color: AppPalette.of(context).mutedForeground,
);
