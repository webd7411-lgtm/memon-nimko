import 'package:flutter/material.dart';
import 'services/api_service.dart';
import 'services/sync_and_gps_service.dart';
import 'screens/login_screen.dart';
import 'screens/home_screen.dart';

void main() {
  WidgetsFlutterBinding.ensureInitialized();
  runApp(const OrderBookerApp());
}

class OrderBookerApp extends StatefulWidget {
  const OrderBookerApp({super.key});

  @override
  State<OrderBookerApp> createState() => _OrderBookerAppState();
}

class _OrderBookerAppState extends State<OrderBookerApp> {
  final ApiService _api = ApiService();
  late final SyncAndGpsService _syncService;
  bool? _isLoggedIn;

  @override
  void initState() {
    super.initState();
    _syncService = SyncAndGpsService(_api);
    _checkAuth();
  }

  Future<void> _checkAuth() async {
    final token = await _api.getToken();
    setState(() {
      _isLoggedIn = token != null && token.isNotEmpty;
    });
  }

  @override
  void dispose() {
    _syncService.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return MaterialApp(
      title: 'Order Booker',
      debugShowCheckedModeBanner: false,
      theme: ThemeData(
        colorSchemeSeed: const Color(0xFF0F766E),
        useMaterial3: true,
      ),
      home: _isLoggedIn == null
          ? const Scaffold(body: Center(child: CircularProgressIndicator()))
          : (_isLoggedIn!
              ? HomeScreen(api: _api, syncService: _syncService)
              : LoginScreen(api: _api, syncService: _syncService)),
    );
  }
}
