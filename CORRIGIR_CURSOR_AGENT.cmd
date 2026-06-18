@echo off
title Corrigir Cursor Agent
echo Execute como Administrador se possivel.
powershell -NoProfile -ExecutionPolicy Bypass -File "%~dp0corrigir_cursor_agent.ps1"
pause
