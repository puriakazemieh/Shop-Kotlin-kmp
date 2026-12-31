"""Offline copy and route checks. Never place a call."""
from pathlib import Path
import re

root = Path('feature/clinic/src/commonMain/kotlin/com/kazemieh/clinic')
screen = (root / 'resources/EmergencyResourcesScreen.kt').read_text()
nav = Path('core/navigation/src/commonMain/kotlin/com/kazemieh/navigation/ClinicNavigation.kt').read_text()
assert 'navController.navigate(Screen.EmergencyResources)' in nav
assert 'composable<Screen.EmergencyResources>' in nav
assert 'IconButton(onClick = navigateToEmergencyResources)' in (root / 'list/TherapistListScreen.kt').read_text()
services = dict(re.findall(r'EmergencyResource\("([^"]+)", "(\d+)"', screen))
assert services == {'اورژانس پزشکی': '115', 'پلیس': '110', 'اورژانس اجتماعی': '123', 'صدای مشاور بهزیستی': '1480'}
assert all(text in screen for text in ['ایران', 'منتظر', 'شماره‌گیری', 'tel:${resource.phone}', 'catch ('])
print('Offline contacts, fallback copy and navigation wiring OK')
