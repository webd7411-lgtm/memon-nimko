import 'package:dio/dio.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';

class ApiService {
  // Change this to your live HTTPS domain before building for Play Store
static const String baseUrl = 'http://192.168.100.182:8000/api/booker';

  final Dio _dio = Dio(BaseOptions(
    baseUrl: baseUrl,
    connectTimeout: const Duration(seconds: 15),
    receiveTimeout: const Duration(seconds: 25),
    headers: {'Accept': 'application/json'},
  ));

  final FlutterSecureStorage _storage = const FlutterSecureStorage();

  ApiService() {
    _dio.interceptors.add(InterceptorsWrapper(
      onRequest: (options, handler) async {
        final token = await _storage.read(key: 'auth_token');
        if (token != null && token.isNotEmpty) {
          options.headers['Authorization'] = 'Bearer $token';
        }
        return handler.next(options);
      },
    ));
  }

  Future<Map<String, dynamic>> login(String email, String password) async {
    final res = await _dio.post('/login', data: {
      'email': email,
      'password': password,
      'device_name': 'flutter_android',
    });
    if (res.data['success'] == true && res.data['token'] != null) {
      await _storage.write(key: 'auth_token', value: res.data['token']);
    }
    return Map<String, dynamic>.from(res.data);
  }

  Future<void> logout() async {
    try {
      await _dio.post('/logout');
    } catch (_) {}
    await _storage.delete(key: 'auth_token');
  }

  Future<String?> getToken() => _storage.read(key: 'auth_token');

  Future<Map<String, dynamic>> syncMasterData() async {
    final res = await _dio.get('/sync-data');
    return Map<String, dynamic>.from(res.data);
  }

  Future<Map<String, dynamic>> getDashboard() async {
    final res = await _dio.get('/dashboard');
    return Map<String, dynamic>.from(res.data);
  }

  Future<List<dynamic>> getBookings() async {
    final res = await _dio.get('/bookings');
    return List<dynamic>.from(res.data['bookings'] ?? []);
  }

  Future<Map<String, dynamic>> createBooking(Map<String, dynamic> payload) async {
    final res = await _dio.post('/bookings', data: payload);
    return Map<String, dynamic>.from(res.data);
  }

  Future<Map<String, dynamic>> syncOfflineBookings(List<Map<String, dynamic>> bookings) async {
    final res = await _dio.post('/bookings/sync', data: {'bookings': bookings});
    return Map<String, dynamic>.from(res.data);
  }

  Future<void> sendLocations(List<Map<String, dynamic>> locations) async {
    await _dio.post('/location', data: {'locations': locations});
  }
}
