"""Use only in the synthetic Chromium session, with no personal tabs."""
import pyatspi

def focus(event):
    try:
        if event.detail1 and event.source.getApplication().name.lower() in ('chromium','google chrome'):
            print(event.source.getRoleName(), event.source.name, flush=True)
    except RuntimeError:
        pass

pyatspi.Registry.registerEventListener(focus,'object:state-changed:focused')
pyatspi.Registry.start()
