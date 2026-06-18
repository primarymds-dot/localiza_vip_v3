Set WshShell = CreateObject("WScript.Shell")
cmd = "cmd /c cd /d C:\Users\FERNANDO\Desktop\localiza_vip && RECRIAR_BANCO_LOCALIZA_VIP.cmd"
WshShell.Run cmd, 1, True
