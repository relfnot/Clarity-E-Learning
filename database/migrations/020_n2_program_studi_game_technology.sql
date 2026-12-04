-- 020_n2_program_studi_game_technology.sql
-- Mahasiswa dengan NIM berkode N2 berasal dari Program Studi Game Technology (S1)

UPDATE users
SET program_studi = 'Game Technology (S1)'
WHERE role = 'mahasiswa'
  AND UPPER(nim_nip) LIKE '%N2%';
