import 'package:audioplayers/audioplayers.dart';

/// The loud in-app alarm: loops while an order waits to be accepted or a waiter call waits, and stops by itself
/// once the team has handled them. Plays on the alarm stream, so a low media volume does not mute it.
class Alarm {
  final AudioPlayer _player = AudioPlayer(playerId: 'theline-alarm');
  bool _ringing = false;
  bool _ready = false;

  bool get ringing => _ringing;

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
    await _player.setReleaseMode(ReleaseMode.loop);
    await _player.setVolume(1);
  }

  Future<void> update({required bool shouldRing}) async {
    if (shouldRing == _ringing) return;
    _ringing = shouldRing;
    try {
      if (shouldRing) {
        await _prepare();
        await _player.play(AssetSource('sounds/alarm_loop.wav'));
      } else {
        await _player.stop();
      }
    } catch (_) {
      _ringing = false;
    }
  }

  Future<void> dispose() => _player.dispose();
}
