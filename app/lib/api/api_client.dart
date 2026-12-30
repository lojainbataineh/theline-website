import 'dart:typed_data';

import 'package:dio/dio.dart';

import '../config.dart';
import 'models.dart';

/// Any refusal from the site. [order] is set on 409 (the order changed on another device).
class ApiException implements Exception {
  ApiException(this.status, this.message, {this.order});

  final int status;
  final String message;
  final Order? order;

  bool get unauthorized => status == 401 || status == 403;
  bool get offline => status == 0;

  @override
  String toString() => message;
}

/// The only way the app talks to the site: /api/v1 with a Sanctum token (docs/API.md).
class ApiClient {
  ApiClient() {
    _dio.interceptors.add(
      InterceptorsWrapper(
        onRequest: (options, handler) {
          options.headers['Accept-Language'] = locale;
          if (token != null) {
            options.headers['Authorization'] = 'Bearer $token';
          }
          handler.next(options);
        },
      ),
    );
  }

  final Dio _dio = Dio(
    BaseOptions(
      baseUrl: '${AppConfig.apiBase}/api/v1',
      headers: {'Accept': 'application/json'},
      connectTimeout: const Duration(seconds: 10),
      receiveTimeout: const Duration(seconds: 15),
    ),
  );

  String? token;
  String locale = 'ar';

  Future<({String token, TeamUser user})> login(String email, String password, String deviceName) async {
    final data = await _send(() => _dio.post('/auth/login', data: {'email': email, 'password': password, 'device_name': deviceName}));

    return (token: data['token'] as String, user: TeamUser.fromJson(data['user']));
  }

  Future<void> logout() => _send(() => _dio.post('/auth/logout'));

  Future<TeamUser> me() async => TeamUser.fromJson((await _send(() => _dio.get('/me')))['data']);


  Future<LiveData> live() async => LiveData.fromJson(await _send(() => _dio.get('/live')));

  /// The numbers on the side menu's badges, by section name; only this account's own sections come back.
  Future<Map<String, int>> counts() async {
    final data = (await _send(() => _dio.get('/counts')))['data'] as Map? ?? const {};
    return {for (final entry in data.entries) '${entry.key}': (entry.value as num?)?.toInt() ?? 0};
  }

  Future<TodayData> today() async => TodayData.fromJson(await _send(() => _dio.get('/orders/today')));

  Future<Order> order(String reference) async => Order.fromJson((await _send(() => _dio.get('/orders/$reference')))['data']);

  /// Accept with the minutes the team chose (null: the minutes worked out at ordering).
  Future<Order> accept(String reference, {int? minutes}) async =>
      Order.fromJson((await _send(() => _dio.post('/orders/$reference/accept', data: {'minutes': ?minutes})))['data']);

  /// −5 / +5 on an accepted order's promised time.
  Future<Order> shiftTime(String reference, int change) async =>
      Order.fromJson((await _send(() => _dio.post('/orders/$reference/time', data: {'change': change})))['data']);

  Future<Order> moveTo(String reference, String status) async =>
      Order.fromJson((await _send(() => _dio.post('/orders/$reference/status', data: {'status': status})))['data']);

  Future<Order> cancel(String reference, String reason) async =>
      Order.fromJson((await _send(() => _dio.post('/orders/$reference/cancel', data: {'reason': reason})))['data']);

  /// Busy needs [extraMinutes]; [durationMinutes] null keeps busy on until someone changes it.
  Future<ShopStatus> setShopStatus(String status, {int? extraMinutes, int? durationMinutes}) async {
    final body = await _send(
      () => _dio.put(
        '/settings/status',
        data: {
          'status': status,
          if (status == 'busy') ...{'extra_minutes': extraMinutes, 'duration_minutes': durationMinutes},
        },
      ),
    );

    return ShopStatus.fromJson(body['data']);
  }

  Future<ProductCatalog> products() async => ProductCatalog.fromJson(await _send(() => _dio.get('/products')));

  /// The admin tab's lists: categories in menu order with their counts (docs/API.md).
  Future<ProductCategoryList> productCategories() async =>
      ProductCategoryList.fromJson(await _send(() => _dio.get('/products/categories')));

  /// One page of products: in a category ([category] an id or `other`), matching [search], or both.
  Future<ProductPage> productPage({String? category, String search = '', int page = 1, int perPage = 30}) async {
    final query = <String, dynamic>{
      'category': ?category,
      if (search.trim().isNotEmpty) 'search': search.trim(),
      'page': page,
      'per_page': perPage,
    };

    return ProductPage.fromJson(await _send(() => _dio.get('/products', queryParameters: query)));
  }

  /// Changes only what is passed: the "available" switch and/or the stock counter ([clearStock] sets no limit).
  /// Answers with the saved product and the fresh counts of its categories.
  Future<ProductSaved> updateProduct(int id, {bool? available, int? stockQty, bool clearStock = false}) async {
    final data = <String, dynamic>{'available': ?available, if (clearStock) 'stock_qty': null else 'stock_qty': ?stockQty};

    return ProductSaved.fromJson(await _send(() => _dio.patch('/products/$id', data: data)));
  }

  /// Adds a product ([id] null) or changes the fields in [fields] (names as in docs/API.md).
  Future<ProductItem> saveProduct(int? id, Map<String, dynamic> fields) async {
    final data = await _send(() => id == null ? _dio.post('/products', data: fields) : _dio.patch('/products/$id', data: fields));

    return ProductItem.fromJson(data['data']);
  }

  /// Replaces the product's options with [groups], in this order (names as in docs/API.md).
  Future<ProductItem> saveProductOptions(int id, List<OptionGroupDraft> groups) async {
    final data = await _send(() => _dio.put('/products/$id/options', data: {'groups': groups.map((g) => g.toJson()).toList()}));

    return ProductItem.fromJson(data['data']);
  }

  /// Uploads the product photo (already resized on the phone).
  Future<ProductItem> uploadProductImage(int id, Uint8List bytes, String fileName) async {
    final form = FormData.fromMap({'image': MultipartFile.fromBytes(bytes, filename: fileName)});

    return ProductItem.fromJson((await _send(() => _dio.post('/products/$id/image', data: form)))['data']);
  }

  /// Owner only: every category in menu order (docs/API.md, "Categories (owner)").
  Future<CategoryList> categories() async => CategoryList.fromJson(await _send(() => _dio.get('/categories')));

  /// Adds a category ([id] null) or changes the fields in [fields].
  Future<CategoryItem> saveCategory(int? id, Map<String, dynamic> fields) async {
    final data = await _send(() => id == null ? _dio.post('/categories', data: fields) : _dio.patch('/categories/$id', data: fields));

    return CategoryItem.fromJson(data['data']);
  }

  Future<CategoryItem> setCategoryVisible(int id, bool visible) async =>
      CategoryItem.fromJson((await _send(() => _dio.put('/categories/$id/visibility', data: {'visible': visible})))['data']);

  /// [slot] is 'image' (the menu section picture) or 'image_tab' (the tab icon); already resized on the phone.
  Future<CategoryItem> uploadCategoryImage(int id, String slot, Uint8List bytes, String fileName) async {
    final form = FormData.fromMap({'slot': slot, 'image': MultipartFile.fromBytes(bytes, filename: fileName)});

    return CategoryItem.fromJson((await _send(() => _dio.post('/categories/$id/image', data: form)))['data']);
  }

  /// Refused with a clear message (422) while the category has products.
  Future<void> deleteCategory(int id) => _send(() => _dio.delete('/categories/$id'));

  Future<SalesSummary> salesSummary() async => SalesSummary.fromJson(await _send(() => _dio.get('/reports/summary')));

  Future<void> handleCall(int id) => _send(() => _dio.post('/waiter-calls/$id/handle'));

  Future<void> saveDevice(String pushToken, String deviceName) => _send(
    () => _dio.post(
      '/devices',
      data: {'token': pushToken, 'platform': 'android', 'device_name': deviceName, 'app_version': AppConfig.appVersion},
    ),
  );

  Future<void> removeDevice(String pushToken) => _send(() => _dio.delete('/devices', data: {'token': pushToken}));

  /// The CliQ receipt (image or PDF), fetched with the token.
  Future<({Uint8List bytes, String type})> receipt(String url) async {
    try {
      final response = await _dio.get<List<int>>(
        url,
        options: Options(responseType: ResponseType.bytes, headers: {'Accept': '*/*'}),
      );

      return (bytes: Uint8List.fromList(response.data ?? []), type: response.headers.value('content-type') ?? '');
    } on DioException catch (e) {
      throw _error(e);
    }
  }

  /// The owner's admin sections (docs/API.md, "Admin sections"): plain JSON, read by each section's screen.
  Future<Map<String, dynamic>> getJson(String path, {Map<String, dynamic>? query}) async =>
      ((await _send(() => _dio.get(path, queryParameters: query))) as Map).cast<String, dynamic>();

  /// POST, PATCH, PUT or DELETE on an admin section; null for an empty answer (204).
  Future<Map<String, dynamic>?> sendJson(String method, String path, [Map<String, dynamic>? data]) async {
    final body = await _send(
      () => _dio.request(
        path,
        data: data,
        options: Options(method: method),
      ),
    );

    return body is Map ? body.cast<String, dynamic>() : null;
  }

  /// A multipart upload (a picture) to an admin section.
  Future<Map<String, dynamic>?> sendForm(String path, FormData form) async {
    final body = await _send(() => _dio.post(path, data: form));

    return body is Map ? body.cast<String, dynamic>() : null;
  }

  Future<dynamic> _send(Future<Response<dynamic>> Function() request) async {
    try {
      return (await request()).data;
    } on DioException catch (e) {
      throw _error(e);
    }
  }

  ApiException _error(DioException e) {
    final response = e.response;
    if (response == null) {
      return ApiException(0, locale == 'en' ? 'No connection to the shop server.' : 'لا يوجد اتصال بخادم المحل.');
    }
    final body = response.data is Map ? (response.data as Map).cast<String, dynamic>() : <String, dynamic>{};
    final errors = body['errors'] is Map ? (body['errors'] as Map).values.expand((v) => v is List ? v : [v]).join('\n') : null;

    return ApiException(
      response.statusCode ?? 0,
      errors ?? body['message']?.toString() ?? 'HTTP ${response.statusCode}',
      order: body['order'] is Map ? Order.fromJson((body['order'] as Map).cast<String, dynamic>()) : null,
    );
  }
}
