import 'dart:async';

import 'package:audioplayers/audioplayers.dart';

/// What the open app plays while something waits for the team (protocol Step 8): the loud alarm for new orders,
/// the softer chime for waiter calls, and with both open the alarm twice, then the chime, repeating. It stops by
/// itself once the team has handled them. Plays on the alarm stream, so a low media volume does not mute it.
/// The web screen plays the same two sounds (site/resources/js/ops.js).
enum AlarmSound { order, waiter }

/// The order of sounds for what is waiting; empty when nothing is.
List<AlarmSound> alarmPattern({required bool orders, required bool calls}) {
  if (orders && calls) return const [AlarmSound.order, AlarmSound.order, AlarmSound.waiter];
  if (orders) return const [AlarmSound.order];
  if (calls) return const [AlarmSound.waiter];
  return const [];
}

class Alarm {
  final AudioPlayer _player = AudioPlayer(playerId: 'theline-alarm');
  AudioPlayer? _inbox;
  StreamSubscription<void>? _done;
  List<AlarmSound> _pattern = const [];
  int _step = 0;
  bool _ready = false;

  bool get ringing => _pattern.isNotEmpty;
  List<AlarmSound> get pattern => _pattern;

  static String _asset(AlarmSound sound) => sound == AlarmSound.order ? 'sounds/alarm_loop.wav' : 'sounds/waiter_chime.wav';

  Future<void> _prepare() async {
    if (_ready) return;
    _ready = true;
    await _player.setAudioContext(
      AudioContext(
        android: const AudioContextAndroid(
          usageType: AndroidUsageType.alarm,
          contentType: AndroidContentType.sonification,
          audioFocus: AndroidAudioFocus.gainTransientMayDuck,
          stayAwake: true,
        ),
      ),
    );
    // Each sound plays once and the next one starts when it ends, so the pattern can mix the two files.
    await _player.setReleaseMode(ReleaseMode.stop);
    await _player.setVolume(1);
    _done = _player.onPlayerComplete.listen((_) => _playStep(_step + 1));
  }

  Future<void> _playStep(int step) async {
    if (_pattern.isEmpty) return;
    _step = step % _pattern.length;
    try {
      await _player.play(AssetSource(_asset(_pattern[_step])));
    } catch (_) {
      _pattern = const [];
    }
  }

  /// Called after every refresh with what is waiting now.
  Future<void> update({required bool orders, required bool calls}) async {
    final next = alarmPattern(orders: orders, calls: calls);
    if (_sameAs(next)) return;
    _pattern = next;
    try {
      if (next.isEmpty) {
        await _player.stop();
      } else {
        await _prepare();
        await _player.stop();
        await _playStep(0);
      }
    } catch (_) {
      _pattern = const [];
    }
  }

  bool _sameAs(List<AlarmSound> other) {
    if (other.length != _pattern.length) return false;
    for (var i = 0; i < other.length; i++) {
      if (other[i] != _pattern[i]) return false;
    }
    return true;
  }

  /// The owner's inbox sound, once, while the app is open: a customer's new message or a new rating. Short and soft,
  /// on the notification stream, and it never touches the alarm pattern.
  Future<void> playInbox() async {
    try {
      _inbox ??= AudioPlayer(playerId: 'theline-inbox');
      await _inbox!.setAudioContext(
        AudioContext(
          android: const AudioContextAndroid(
            usageType: AndroidUsageType.notification,
            contentType: AndroidContentType.sonification,
            audioFocus: AndroidAudioFocus.none,
          ),
        ),
      );
      await _inbox!.setReleaseMode(ReleaseMode.stop);
      await _inbox!.play(AssetSource('sounds/inbox.wav'));
    } catch (_) {
      // No sound is better than a crash.
    }
  }

  Future<void> dispose() async {
    await _done?.cancel();
    await _inbox?.dispose();
    await _player.dispose();
  }
}
