#!/usr/bin/env bash
# Toda la suite repartida en cuatro procesos, cada uno con su base de datos.
# Requiere las bases liceo_innovarte_testing, _2, _3 y _4. No correr dos veces a la vez.
set -u
cd "$(dirname "$0")/.."

logs=$(mktemp -d)
declare -a buckets=("" "" "" "") load=(0 0 0 0)

# Reparto: los archivos con más pruebas primero, cada uno al proceso menos cargado.
while read -r count file; do
    min=0
    for i in 1 2 3; do (( load[i] < load[min] )) && min=$i; done
    buckets[min]+="$file "
    (( load[min] += count ))
done < <(find tests -name '*Test.php' | while read -r f; do
    printf '%s %s\n' "$(grep -cE 'function test|#\[Test\]|^(it|test)\(' "$f")" "$f"
done | sort -rn)

pids=()
for i in 0 1 2 3; do
    db=liceo_innovarte_testing
    (( i > 0 )) && db="${db}_$((i + 1))"
    # TEST_TOKEN separa también las carpetas de Storage::fake().
    DB_DATABASE="$db" TEST_TOKEN="$((i + 1))" php artisan test ${buckets[i]} > "$logs/$i.log" 2>&1 &
    pids+=($!)
done

status=0
for i in 0 1 2 3; do
    wait "${pids[i]}" || status=1
    echo "== proceso $((i + 1))"
    tail -n 5 "$logs/$i.log" | cut -c1-4000
done
echo "Registros completos en $logs"
exit $status
