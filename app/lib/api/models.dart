/// Plain models for the JSON in docs/API.md.
library;

double _num(dynamic value) => value is num ? value.toDouble() : double.tryParse('$value') ?? 0;

class TeamUser {
  TeamUser({required this.name, required this.email, required this.role, required this.roleLabel, required this.locale});

  factory TeamUser.fromJson(Map<String, dynamic> json) => TeamUser(
    name: json['name'] ?? '',
    email: json['email'] ?? '',
    role: json['role'] ?? 'staff',
    roleLabel: json['role_label'] ?? '',
    locale: json['locale'] ?? 'ar',
  );

  final String name;
  final String email;
  final String role;
  final String roleLabel;
  final String locale;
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
      total = _num(json['total']);

  final int qty;
  final String name;
  final List<OrderOption> options;
  final String optionsText;
  final String? note;
  final double total;
}

class StatusChange {
  StatusChange.fromJson(Map<String, dynamic> json)
    : status = json['status'] ?? '',
      label = json['status_label'] ?? '',
      at = DateTime.tryParse(json['at'] ?? '')?.toLocal(),
      by = json['by'],
      reason = json['reason'];

  final String status;
  final String label;
  final DateTime? at;
  final String? by;
  final String? reason;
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
      subtotal = _num(json['totals']?['subtotal']),
      deliveryFee = _num(json['totals']?['delivery_fee']),
      discount = _num(json['totals']?['discount']),
      total = _num(json['totals']?['total']),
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
  final double subtotal;
  final double deliveryFee;
  final double discount;
  final double total;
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

class LiveData {
  LiveData.fromJson(Map<String, dynamic> json)
    : receiving = json['receiving'] == true,
      pending = newestFirst(((json['pending'] as List?) ?? []).map((o) => Order.fromJson(o))),
      working = newestFirst(((json['working'] as List?) ?? []).map((o) => Order.fromJson(o))),
      calls = ((json['waiter_calls'] as List?) ?? []).map((c) => WaiterCall.fromJson(c)).toList(),
      pollSeconds = json['poll_seconds'] ?? 5;

  final bool receiving;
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
