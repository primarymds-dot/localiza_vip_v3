@echo off
REM Teste local do Windows (fora do Agent) - duplo clique ou execute no cmd externo
echo === TESTE CMD ===
echo TESTE
where cmd
where powershell
echo Exit code cmd: %ERRORLEVEL%
pause
