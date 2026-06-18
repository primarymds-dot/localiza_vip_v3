Set shell = CreateObject("Shell.Application")
shell.ShellExecute "powershell.exe", "-NoProfile -ExecutionPolicy Bypass -File ""C:\Users\FERNANDO\Desktop\localiza_vip\EXECUTAR_RESTAURACAO_TOTAL.ps1""", "C:\Users\FERNANDO\Desktop\localiza_vip", "runas", 1
