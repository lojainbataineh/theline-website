/// Plain models for the JSON in docs/API.md.
library;

double _num(dynamic value) => value is num ? value.toDouble() : double.tryParse('$value') ?? 0;

class TeamUser {
  TeamUser({required this.name, required this.email, required this.role, required this.roleLabel, required this.locale, this.manageLoyalty = false});

  factory TeamUser.fromJson(Map<String, dynamic> json) => TeamUser(
    name: json['name'] ?? '',
    email: json['email'] ?? '',
    role: json['role'] ?? 'staff',
    roleLabel: json['role_label'] ?? '',
    locale: json['locale'] ?? 'ar',
    manageLoyalty: json['manage_loyalty'] == true,
  );

  final String name;
  final String email;
  final String role;
  final String roleLabel;
  final String locale;

  /// "إدارة نقاط الولاء": the loyalty section in the side menu. False from an older site that does not send it.
  final bool manageLoyalty;

  /// The owner also sees the sales summary (same rule as the web admin).
  bool get isOwner => role == 'owner';
}

class OrderOption {
  OrderOption(this.group, this.name, this.price);

  final String group;
  final String name;
  final double price;
}

class OrderLine {
  OrderLine.fromJson(Map<String, dynamic> json)
    : qty = json['qty'] ?? 1,
      name = json['name'] ?? '',
      options = ((json['options'] as List?) ?? []).map((o) => OrderOption(o['group'] ?? '', o['name'] ?? '', _num(o['price']))).toList(),
      optionsText = json['options_text'] ?? '',
      note = json['note'],
      total = _num(json['total']),
      reward = json['reward'] == true,
      listPrice = json['list_price'] == null ? null : _num(json['list_price']);

  final int qty;
  final String name;
  final List<OrderOption> options;
  final String optionsText;
  final String? note;
  final double total;

  /// The free item of a loyalty reward (at 0.00); [listPrice] is its menu price.
  final bool reward;
  final double? listPrice;
}

/// An order's loyalty points and reward (FEATURE-REVIEW item 13). Null for orders placed while points were off and
/// from an older site.
class OrderLoyalty {
  OrderLoyalty.fromJson(Map<String, dynamic> json)
    : points = (json['points'] as num?)?.toInt() ?? 0,
      state = json['state'] ?? 'pending',
      rewardName = json['reward']?['name'],
      rewardPoints = (json['reward']?['points'] as num?)?.toInt() ?? 0,
      rewardValue = _num(json['reward']?['value']),
      redeemPoints = (json['redeem']?['points'] as num?)?.toInt() ?? 0,
      redeemDiscount = _num(json['redeem']?['discount']),
      redeemLabel = json['redeem']?['label'],
      balance = (json['balance'] as num?)?.toInt();

  final int points;

  /// «تبديل النقاط»: the points used for a discount on the items, its value and the receipt's line.
  final int redeemPoints;
  final double redeemDiscount;
  final String? redeemLabel;

  /// The customer's points balance now (null for a guest).
  final int? balance;

  bool get hasRedeem => redeemPoints > 0;

  /// pending (until completed), added, or none (cancelled).
  final String state;
  final String? rewardName;
  final int rewardPoints;
  final double rewardValue;

  bool get hasReward => rewardName != null;
}

class StatusChange {
  StatusChange.fromJson(Map<String, dynamic> json)
    : status = json['status'] ?? '',
      label = json['status_label'] ?? '',
      at = DateTime.tryParse(json['at'] ?? '')?.toLocal(),
      by = json['by'],
      reason = json['reason'],
      isTimeChange = json['kind'] == 'time',
      minutes = (json['minutes'] as num?)?.toInt();

  final String status;
  final String label;
  final DateTime? at;
  final String? by;
  final String? reason;

  /// A −5 / +5 change of the promised time: the status stays as it was (protocol Step 10, item 12).
  final bool isTimeChange;
  final int? minutes;
}

/// The order's time (protocol Step 10, item 12): the minutes worked out at ordering, the promised time, and whether
/// the team may still move it. Null fields on an older server.
class OrderTime {
  OrderTime.fromJson(Map<String, dynamic> json)
    : estimateMinutes = (json['estimate_minutes'] as num?)?.toInt(),
      driveMinutes = (json['drive_minutes'] as num?)?.toInt(),
      acceptMinutes = (json['accept_minutes'] as num?)?.toInt(),
      promisedAt = _date(json['promised_at']),
      promisedClock = json['promised_clock'],
      minutesLeft = (json['minutes_left'] as num?)?.toInt(),
      late = json['late'] == true,
      canChange = json['can_change'] == true,
      step = (json['step'] as num?)?.toInt() ?? 5;

  final int? estimateMinutes;
  final int? driveMinutes;
  final int? acceptMinutes;
  final DateTime? promisedAt;
  final String? promisedClock;
  final int? minutesLeft;
  final bool late;
  final bool canChange;
  final int step;
}

class Order {
  Order.fromJson(Map<String, dynamic> json)
    : id = json['id'],
      number = json['number'],
      reference = json['reference'],
      createdAt = _date(json['created_at']),
      ageMinutes = json['age_minutes'] ?? 0,
      status = json['status'],
      statusLabel = json['status_label'] ?? '',
      nextStatus = json['next_status'],
      nextLabel = json['next_label'],
      canCancel = json['can_cancel'] == true,
      channel = json['channel'],
      channelLabel = json['channel_label'] ?? '',
      place = json['place'],
      tableCode = json['sales_unit']?['table_code'],
      customerName = json['customer']?['name'] ?? '',
      customerPhone = json['customer']?['phone'] ?? '',
      paymentMethod = json['payment']?['method'] ?? '',
      paymentMethodLabel = json['payment']?['method_label'] ?? '',
      paymentStatus = json['payment']?['status'] ?? '',
      paymentStatusLabel = json['payment']?['status_label'] ?? '',
      paymentReference = json['payment']?['reference'],
      paymentNote = json['payment']?['note'],
      receiptUrl = json['payment']?['receipt_url'],
      lines = ((json['lines'] as List?) ?? []).map((l) => OrderLine.fromJson(l)).toList(),
      notes = json['notes'],
      prepMinutes = json['prep_minutes'],
      time = json['time'] is Map ? OrderTime.fromJson((json['time'] as Map).cast<String, dynamic>()) : null,
      subtotal = _num(json['totals']?['subtotal']),
      deliveryFee = _num(json['totals']?['delivery_fee']),
      discount = _num(json['totals']?['discount']),
      pointsDiscount = _num(json['totals']?['points_discount']),
      total = _num(json['totals']?['total']),
      loyalty = json['loyalty'] is Map ? OrderLoyalty.fromJson((json['loyalty'] as Map).cast<String, dynamic>()) : null,
      address = (json['address'] as Map?)?.cast<String, dynamic>(),
      car = (json['car'] as Map?)?.cast<String, dynamic>(),
      history = ((json['history'] as List?) ?? []).map((h) => StatusChange.fromJson(h)).toList();

  final int id;
  final int number;
  final String reference;

  /// When the order was placed; null when the API sent no readable date.
  final DateTime? createdAt;
  final int ageMinutes;
  final String status;
  final String statusLabel;
  final String? nextStatus;
  final String? nextLabel;
  final bool canCancel;
  final String channel;
  final String channelLabel;
  final String? place;
  final String? tableCode;
  final String customerName;
  final String customerPhone;
  final String paymentMethod;
  final String paymentMethodLabel;
  final String paymentStatus;
  final String paymentStatusLabel;
  final String? paymentReference;
  final String? paymentNote;
  final String? receiptUrl;
  final List<OrderLine> lines;
  final String? notes;
  final int? prepMinutes;
  final OrderTime? time;
  final double subtotal;
  final double deliveryFee;
  final double discount;

  /// The part of [discount] paid with points («تبديل النقاط»).
  final double pointsDiscount;
  final double total;
  final OrderLoyalty? loyalty;
  final Map<String, dynamic>? address;
  final Map<String, dynamic>? car;
  final List<StatusChange> history;

  bool get isPending => status == 'pending';
  bool get isOpen => status != 'completed' && status != 'cancelled';
}

class WaiterCall {
  WaiterCall.fromJson(Map<String, dynamic> json)
    : id = json['id'],
      label = json['sales_unit']?['label'] ?? json['sales_unit']?['name'] ?? '',
      note = json['note'],
      createdAt = DateTime.parse(json['created_at']).toLocal();

  final int id;
  final String label;
  final String? note;
  final DateTime createdAt;
}

/// The shop's ordering status: open, busy (orders still come in, with [extraMinutes] more wait) or paused.
class ShopStatus {
  const ShopStatus({required this.status, this.extraMinutes = 0, this.endsAt, this.changedBy, this.closedBy, this.opensLabel, this.closesAt});

  ShopStatus.fromJson(Map<String, dynamic> json)
    : status = const {'open', 'busy', 'paused'}.contains(json['status']) ? json['status'] : 'open',
      extraMinutes = (json['extra_minutes'] as num?)?.toInt() ?? 0,
      endsAt = _date(json['ends_at']),
      changedBy = json['changed_by'],
      closedBy = json['closed_by'],
      opensLabel = json['opens_label'],
      closesAt = _date(json['closes_at']);

  /// The status from an older server that only sends the receiving switch.
  ShopStatus.fromReceiving(bool receiving) : this(status: receiving ? 'open' : 'paused');

  static const extraChoices = [10, 20, 30, 45];

  /// How long busy lasts, in minutes; null means until someone changes it.
  static const durationChoices = <int?>[30, 60, 120, null];

  final String status;
  final int extraMinutes;
  final DateTime? endsAt;
  final String? changedBy;

  /// What closes ordering now (protocol Step 10, item 10): 'pause', 'hours' or null. Null from an older server.
  final String? closedBy;

  /// "بنفتح بكرا الساعة 9:00 ص" while the working hours close the shop.
  final String? opensLabel;

  /// When today's working hours end; null while closed.
  final DateTime? closesAt;

  bool get closedByHours => closedBy == 'hours';

  bool get isOpen => status == 'open';
  bool get isBusy => status == 'busy';
  bool get isPaused => status == 'paused';

  /// Whole minutes until busy ends by itself (at least 1); null when it does not end by itself.
  int? minutesLeft([DateTime? now]) {
    final end = endsAt;
    if (end == null) return null;
    final seconds = end.difference(now ?? DateTime.now()).inSeconds;

    return seconds <= 0 ? 1 : (seconds / 60).ceil();
  }
}

class LiveData {
  LiveData.fromJson(Map<String, dynamic> json)
    : receiving = json['receiving'] == true,
      shopStatus = json['shop_status'] is Map<String, dynamic>
          ? ShopStatus.fromJson(json['shop_status'])
          : ShopStatus.fromReceiving(json['receiving'] == true),
      pending = newestFirst(((json['pending'] as List?) ?? []).map((o) => Order.fromJson(o))),
      working = newestFirst(((json['working'] as List?) ?? []).map((o) => Order.fromJson(o))),
      calls = ((json['waiter_calls'] as List?) ?? []).map((c) => WaiterCall.fromJson(c)).toList(),
      pollSeconds = json['poll_seconds'] ?? 5;

  final bool receiving;
  final ShopStatus shopStatus;
  final List<Order> pending;
  final List<Order> working;
  final List<WaiterCall> calls;
  final int pollSeconds;
}

class TodayData {
  TodayData.fromJson(Map<String, dynamic> json)
    : orders = newestFirst(((json['data'] as List?) ?? []).map((o) => Order.fromJson(o))),
      count = json['summary']?['orders'] ?? 0,
      cancelled = json['summary']?['cancelled'] ?? 0,
      open = json['summary']?['open'] ?? 0,
      sales = _num(json['summary']?['sales']);

  final List<Order> orders;
  final int count;
  final int cancelled;
  final int open;
  final double sales;
}

/// Reads an API date safely: null when it is missing or not a valid date.
DateTime? _date(Object? value) => value is String ? DateTime.tryParse(value)?.toLocal() : null;

/// The one order rule for every order list in the app: the newest order first.
/// Orders without a date go last; equal times fall back to the higher id (the later order).
List<Order> newestFirst(Iterable<Order> orders) {
  return orders.toList()..sort((a, b) {
    final at = a.createdAt, bt = b.createdAt;
    if (at != null && bt != null && at != bt) return bt.compareTo(at);
    if (at != null && bt == null) return -1;
    if (at == null && bt != null) return 1;

    return b.id.compareTo(a.id);
  });
}

/// A menu item in the admin tab: its availability, and every field of the product form.
class ProductItem {
  ProductItem.fromJson(Map<String, dynamic> json)
    : id = json['id'],
      name = json['name'] ?? '',
      nameAr = json['name_ar'] ?? json['name'] ?? '',
      nameEn = json['name_en'] ?? '',
      descriptionAr = json['description_ar'],
      descriptionEn = json['description_en'],
      categoryId = json['category_id'],
      price = _num(json['price']),
      salePrice = json['sale_price'] == null ? null : _num(json['sale_price']),
      saleStartsAt = json['sale_starts_at'],
      saleEndsAt = json['sale_ends_at'],
      // A site from before the offer dates sends no on_offer: there the sale price always applied.
      onOffer = json.containsKey('on_offer') ? json['on_offer'] == true : json['sale_price'] != null,
      costPrice = json['cost_price'] == null ? null : _num(json['cost_price']),
      prepMinutes = json['prep_time_min'],
      calories = (json['calories'] as num?)?.toInt(),
      allergens = ((json['allergens'] as List?) ?? []).whereType<String>().toList(),
      allergyNoteAr = json['allergy_note_ar'],
      allergyNoteEn = json['allergy_note_en'],
      imageUrl = json['image_url'],
      hasImage = json['has_image'] == true,
      available = json['available'] == true,
      listedOnMenu = json['listed_on_menu'] != false,
      stockQty = json['stock_qty'],
      categoryIds = ((json['category_ids'] as List?) ?? []).whereType<int>().toList(),
      optionGroups = ((json['option_groups'] as List?) ?? []).map((g) => OptionGroupDraft.fromJson(g)).toList();

  final int id;
  final String name;
  final String nameAr;
  final String nameEn;
  final String? descriptionAr;
  final String? descriptionEn;
  final int? categoryId;
  final double price;
  final double? salePrice;

  /// The optional offer window, "2026-12-31 18:00" in shop time; null = always (FEATURE-REVIEW item 11).
  final String? saleStartsAt;
  final String? saleEndsAt;

  /// The sale price applies right now (the server decides, with the dates).
  final bool onOffer;
  final double? costPrice;
  final int? prepMinutes;

  /// Calories and allergens (protocol Step 10, item 33): optional; empty from an older server.
  final int? calories;
  final List<String> allergens;

  /// The optional free-text allergy note («ملاحظة الحساسية»), Arabic and English; null when empty.
  final String? allergyNoteAr;
  final String? allergyNoteEn;
  final String? imageUrl;
  final bool hasImage;

  /// The fixed list of allergen keys, in the site's order.
  static const allergenKeys = ['milk', 'eggs', 'nuts', 'peanuts', 'gluten', 'soy', 'sesame', 'fish', 'shellfish', 'mustard'];
  bool available;
  final bool listedOnMenu;

  /// Null means no stock limit.
  int? stockQty;

  /// The item's options (sugar level, size, add-ons), in menu order.
  final List<OptionGroupDraft> optionGroups;

  /// Every category the product is in, its own section first (empty in no category). Sent with lists asked by
  /// category or search.
  final List<int> categoryIds;

  /// The price a customer pays now: the sale price while the offer runs.
  double get unitPrice => onOffer && salePrice != null ? salePrice! : price;
}

/// One option group of a product (e.g. «السكر»), as the product form edits it.
/// [id] is null for a group not saved yet.
class OptionGroupDraft {
  OptionGroupDraft({this.id, this.nameAr = '', this.nameEn = '', this.type = 'radio', this.required = false, List<OptionValueDraft>? values})
    : values = values ?? [OptionValueDraft()];

  OptionGroupDraft.fromJson(Map<String, dynamic> json)
    : id = json['id'],
      nameAr = json['name_ar'] ?? '',
      nameEn = json['name_en'] ?? '',
      type = json['type'] ?? 'radio',
      required = json['required'] == true,
      values = ((json['values'] as List?) ?? []).map((v) => OptionValueDraft.fromJson(v)).toList();

  final int? id;
  String nameAr;
  String nameEn;

  /// radio or select: one choice. checkbox: several.
  String type;
  bool required;
  List<OptionValueDraft> values;

  bool get multiple => type == 'checkbox';

  OptionGroupDraft copy() => OptionGroupDraft(
    id: id,
    nameAr: nameAr,
    nameEn: nameEn,
    type: type,
    required: required,
    values: values.map((v) => v.copy()).toList(),
  );

  Map<String, dynamic> toJson() => {
    'id': ?id,
    'name_ar': nameAr.trim(),
    'name_en': nameEn.trim(),
    'type': type,
    'required': required,
    'values': values.map((v) => v.toJson()).toList(),
  };
}

class OptionValueDraft {
  OptionValueDraft({this.id, this.nameAr = '', this.nameEn = '', this.price = 0});

  OptionValueDraft.fromJson(Map<String, dynamic> json)
    : id = json['id'],
      nameAr = json['name_ar'] ?? '',
      nameEn = json['name_en'] ?? '',
      price = _num(json['price']);

  final int? id;
  String nameAr;
  String nameEn;
  double price;

  OptionValueDraft copy() => OptionValueDraft(id: id, nameAr: nameAr, nameEn: nameEn, price: price);

  Map<String, dynamic> toJson() => {'id': ?id, 'name_ar': nameAr.trim(), 'name_en': nameEn.trim(), 'price': price};
}

class ProductGroup {
  ProductGroup.fromJson(Map<String, dynamic> json)
    : name = json['name'] ?? '',
      products = ((json['products'] as List?) ?? []).map((p) => ProductItem.fromJson(p)).toList();

  final String name;
  final List<ProductItem> products;
}

class CategoryOption {
  CategoryOption(this.id, this.name);
  CategoryOption.fromJson(Map<String, dynamic> json) : id = json['id'], name = json['name'] ?? '';

  final int id;
  final String name;
}

/// GET /products: the products per category, and every category for the product form.
class ProductCatalog {
  ProductCatalog.fromJson(Map<String, dynamic> json)
    : groups = ((json['data'] as List?) ?? []).map((g) => ProductGroup.fromJson(g)).toList(),
      categories = ((json['categories'] as List?) ?? []).map((c) => CategoryOption.fromJson(c)).toList();

  final List<ProductGroup> groups;
  final List<CategoryOption> categories;
}

class SalesFigures {
  SalesFigures.fromJson(Map<String, dynamic>? json)
    : orders = json?['orders'] ?? 0,
      sales = _num(json?['sales']),
      average = _num(json?['average']),
      cancelled = json?['cancelled'] ?? 0;

  final int orders;
  final double sales;
  final double average;
  final int cancelled;
}

class TopProduct {
  TopProduct.fromJson(Map<String, dynamic> json) : name = json['name'] ?? '', qty = json['qty'] ?? 0, sales = _num(json['sales']);

  final String name;
  final int qty;
  final double sales;
}

/// The owner's sales summary: today, the last 30 days and the best sellers.
class SalesSummary {
  SalesSummary.fromJson(Map<String, dynamic> json)
    : today = SalesFigures.fromJson((json['today'] as Map?)?.cast<String, dynamic>()),
      last30 = SalesFigures.fromJson((json['last_30_days'] as Map?)?.cast<String, dynamic>()),
      topProducts = ((json['top_products'] as List?) ?? []).map((p) => TopProduct.fromJson(p)).toList();

  final SalesFigures today;
  final SalesFigures last30;
  final List<TopProduct> topProducts;
}

/// A category on the categories screen (GET /categories).
class CategoryItem {
  CategoryItem.fromJson(Map<String, dynamic> json)
    : id = json['id'],
      name = json['name'] ?? '',
      nameAr = json['name_ar'] ?? '',
      nameEn = json['name_en'] ?? '',
      slug = json['slug'] ?? '',
      visible = json['visible'] ?? true,
      sort = json['sort'],
      homeSort = json['home_sort'],
      imageUrl = json['image_url'],
      tabIconUrl = json['image_tab_url'],
      productsCount = json['products_count'] ?? 0,
      canDelete = json['can_delete'] ?? false;

  final int id;
  final String name;
  final String nameAr;
  final String nameEn;
  final String slug;
  bool visible;
  final int? sort;
  final int? homeSort;
  final String? imageUrl;
  final String? tabIconUrl;
  final int productsCount;
  final bool canDelete;

  CategoryOption get option => CategoryOption(id, name);
}

/// GET /categories: every category in menu order, and the order a new one gets.
class CategoryList {
  CategoryList.fromJson(Map<String, dynamic> json)
    : items = ((json['data'] as List?) ?? []).map((c) => CategoryItem.fromJson(c)).toList(),
      nextSort = json['next_sort'] ?? 1;

  final List<CategoryItem> items;
  final int nextSort;
}

/// A link name like the site's: lower case, dashes between words (Str::slug).
String slugify(String text) =>
    text.toLowerCase().replaceAll(RegExp(r"['’]"), '').replaceAll(RegExp(r'[^a-z0-9]+'), '-').replaceAll(RegExp(r'^-+|-+$'), '');

/// How many products a category holds, how many are available and how many are hidden from the menu.
class CategoryCounts {
  CategoryCounts.fromJson(Map<String, dynamic> json)
    : products = json['products_count'] ?? 0,
      available = json['available_count'] ?? 0,
      hidden = json['hidden_count'] ?? 0;

  final int products;
  final int available;
  final int hidden;
}

/// A menu list on the admin tab's first screen (GET /products/categories). [id] null is "other products": those
/// in no category.
class ProductCategory {
  ProductCategory.fromJson(Map<String, dynamic> json)
    : id = json['id'],
      name = json['name'] ?? '',
      visible = json['visible'] != false,
      imageUrl = json['image_url'],
      counts = CategoryCounts.fromJson(json);

  final int? id;
  final String name;
  final bool visible;
  final String? imageUrl;
  CategoryCounts counts;

  /// The `category` filter of GET /products.
  String get filter => id?.toString() ?? 'other';
}

/// GET /products/categories: the lists in menu order, and every category for the product form.
class ProductCategoryList {
  ProductCategoryList.fromJson(Map<String, dynamic> json)
    : items = ((json['data'] as List?) ?? []).map((c) => ProductCategory.fromJson(c)).toList(),
      categories = ((json['categories'] as List?) ?? []).map((c) => CategoryOption.fromJson(c)).toList();

  final List<ProductCategory> items;
  final List<CategoryOption> categories;

  /// Puts fresh counts in place (from a switch's answer); true when any list changed.
  bool apply(Map<int?, CategoryCounts> fresh) {
    var changed = false;
    for (final item in items) {
      final counts = fresh[item.id];
      if (counts != null) {
        item.counts = counts;
        changed = true;
      }
    }

    return changed;
  }
}

/// One page of GET /products?category=…&search=…&page=….
class ProductPage {
  ProductPage.fromJson(Map<String, dynamic> json)
    : items = ((json['data'] as List?) ?? []).map((p) => ProductItem.fromJson(p)).toList(),
      page = json['meta']?['current_page'] ?? 1,
      lastPage = json['meta']?['last_page'] ?? 1,
      total = json['meta']?['total'] ?? 0;

  final List<ProductItem> items;
  final int page;
  final int lastPage;
  final int total;

  bool get hasMore => page < lastPage;
}

/// PATCH /products/{id}: the saved product and the fresh counts of the categories it touched.
class ProductSaved {
  ProductSaved.fromJson(Map<String, dynamic> json)
    : product = ProductItem.fromJson(json['data']),
      counts = {
        for (final row in (json['category_counts'] as List?) ?? []) (row['id'] as int?): CategoryCounts.fromJson(row),
      };

  final ProductItem product;
  final Map<int?, CategoryCounts> counts;
}
