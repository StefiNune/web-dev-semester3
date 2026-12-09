import subprocess
import pytest

INTERPRETER = 'python'

def run_script(filename, input_data=None):
    proc = subprocess.run(
        [INTERPRETER, filename],
        input='\n'.join(input_data if input_data else []),
        capture_output=True,
        text=True,
        check=False
    )
    return proc.stdout.strip()

# 1. hello
def test_hello_world():
    assert run_script('hello.py') == 'Hello, World!'

# 2. python_if_else
test_data_if_else = [
    ('1', 'Weird'),
    ('2', 'Not Weird'),
    ('3', 'Weird'),
    ('4', 'Not Weird'),
    ('5', 'Weird'),
    ('6', 'Weird'),
    ('7', 'Weird'),
    ('10', 'Weird'),
    ('20', 'Weird'),
    ('21', 'Weird'),
    ('22', 'Not Weird'),
    ('100', 'Not Weird'),
]

@pytest.mark.parametrize("input_data, expected", test_data_if_else)
def test_python_if_else(input_data, expected):
    assert run_script('python_if_else.py', [input_data]) == expected

# 3. arithmetic_operators
test_data_arith = [
    (['1', '2'], ['3', '-1', '2']),
    (['10', '5'], ['15', '5', '50']),
    (['3', '5'], ['8', '-2', '15']),
    (['100', '100'], ['200', '0', '10000']),
    (['1', '1'], ['2', '0', '1']),
    (['50', '25'], ['75', '25', '1250']),
]

@pytest.mark.parametrize("input_data, expected", test_data_arith)
def test_arithmetic_operators(input_data, expected):
    assert run_script('arithmetic_operators.py', input_data).split('\n') == expected

# 4. division
def test_division_basic():
    out = run_script('division.py', ['3', '5']).split('\n')
    assert out[0] == '0'
    assert abs(float(out[1]) - 0.6) < 1e-9

def test_division_exact():
    out = run_script('division.py', ['10', '2']).split('\n')
    assert out[0] == '5'
    assert abs(float(out[1]) - 5.0) < 1e-9

def test_division_negative():
    out = run_script('division.py', ['-7', '2']).split('\n')
    assert out[0] == '-4'
    assert abs(float(out[1]) - (-3.5)) < 1e-9

def test_division_zero():
    out = run_script('division.py', ['5', '0'])
    assert 'zero' in out.lower() or 'Division' in out

def test_division_large():
    out = run_script('division.py', ['10000000000', '3']).split('\n')
    assert out[0] == '3333333333'

# 5. loops
def test_loops_3():
    assert run_script('loops.py', ['3']) == '0\n1\n4'

def test_loops_1():
    assert run_script('loops.py', ['1']) == '0'

def test_loops_5():
    assert run_script('loops.py', ['5']) == '0\n1\n4\n9\n16'

def test_loops_20():
    out = run_script('loops.py', ['20']).split('\n')
    assert len(out) == 20
    assert out[0] == '0'
    assert out[19] == '361'

# 6. print_function
def test_print_function_5():
    assert run_script('print_function.py', ['5']) == '12345'

def test_print_function_1():
    assert run_script('print_function.py', ['1']) == '1'

def test_print_function_3():
    assert run_script('print_function.py', ['3']) == '123'

def test_print_function_20():
    out = run_script('print_function.py', ['20'])
    assert out == '1234567891011121314151617181920'

# 7. second_score
def test_second_score_example():
    assert run_script('second_score.py', ['5', '2 3 6 6 5']) == '5'

def test_second_score_simple():
    assert run_script('second_score.py', ['3', '1 2 3']) == '2'

def test_second_score_duplicates():
    assert run_script('second_score.py', ['4', '10 10 9 9']) == '9'

def test_second_score_negative():
    assert run_script('second_score.py', ['3', '-1 -2 -3']) == '-2'

# 8. nested_list
def test_nested_list_example():
    inp = ['5', 'Гарри', '37.21', 'Берри', '37.21', 'Тина', '37.2', 'Акрити', '41', 'Харш', '39']
    out = run_script('nested_list.py', inp).split('\n')
    assert out == ['Берри', 'Гарри']

def test_nested_list_simple():
    inp = ['2', 'A', '10', 'B', '20']
    out = run_script('nested_list.py', inp).split('\n')
    assert out == ['B']

def test_nested_list_three():
    inp = ['3', 'X', '1', 'Y', '2', 'Z', '3']
    out = run_script('nested_list.py', inp).split('\n')
    assert out == ['Y']

def test_nested_list_alpha_order():
    inp = ['4', 'Zed', '5', 'Anna', '5', 'Mike', '3', 'Bob', '7']
    out = run_script('nested_list.py', inp).split('\n')
    assert out == ['Anna', 'Zed']

# 9. lists
def test_lists_example():
    inp = ['12', 'insert 0 5', 'insert 1 10', 'insert 0 6', 'print',
           'remove 6', 'append 9', 'append 1', 'sort', 'print',
           'pop', 'reverse', 'print']
    out = run_script('lists.py', inp).split('\n')
    assert out == ['[6, 5, 10]', '[1, 5, 9, 10]', '[9, 5, 1]']

def test_lists_append_print():
    inp = ['2', 'append 1', 'print']
    assert run_script('lists.py', inp) == '[1]'

def test_lists_sort():
    inp = ['4', 'append 3', 'append 1', 'append 2', 'sort']
    assert run_script('lists.py', inp) == ''

def test_lists_reverse_print():
    inp = ['4', 'append 1', 'append 2', 'append 3', 'reverse']
    assert run_script('lists.py', inp) == ''

def test_lists_pop_print():
    inp = ['3', 'append 1', 'append 2', 'pop']
    assert run_script('lists.py', inp) == ''

# 10. swap_case
def test_swap_case_example():
    assert run_script('swap_case.py', ['Www.MosPolytech.ru']) == 'wWW.mOSpOLYTECH.RU'

def test_swap_case_pythonist():
    assert run_script('swap_case.py', ['Pythonist 2']) == 'pYTHONIST 2'

def test_swap_case_all_lower():
    assert run_script('swap_case.py', ['abc']) == 'ABC'

def test_swap_case_all_upper():
    assert run_script('swap_case.py', ['ABC']) == 'abc'

def test_swap_case_mixed():
    assert run_script('swap_case.py', ['aBcD']) == 'AbCd'

# 11. split_and_join
def test_split_and_join_example():
    assert run_script('split_and_join.py', ['this is a string']) == 'this-is-a-string'

def test_split_and_join_single():
    assert run_script('split_and_join.py', ['hello']) == 'hello'

def test_split_and_join_two():
    assert run_script('split_and_join.py', ['a b']) == 'a-b'

def test_split_and_join_multi_space():
    assert run_script('split_and_join.py', ['a   b    c']) == 'a---b----c'

# 12. max_word
def test_max_word_returns_something():
    out = run_script('max_word.py')
    assert len(out) > 0

def test_max_word_lines():
    out = run_script('max_word.py').split('\n')
    for line in out:
        assert line.strip() != ''

def test_max_word_exact():
    assert run_script('max_word.py') == 'сосредоточенности'

# 13. price_sum
def test_price_sum_format():
    out = run_script('price_sum.py').split()
    assert len(out) == 3
    for v in out:
        float(v)

def test_price_sum_positive():
    out = run_script('price_sum.py').split()
    for v in out:
        assert float(v) > 0

def test_price_sum_exact():
    assert run_script('price_sum.py') == '6842.84 5891.06 6810.90'

# 14. anagram
def test_anagram_yes():
    assert run_script('anagram.py', ['listen', 'silent']) == 'YES'

def test_anagram_no():
    assert run_script('anagram.py', ['hello', 'world']) == 'NO'

def test_anagram_same():
    assert run_script('anagram.py', ['abc', 'abc']) == 'YES'

def test_anagram_different_length():
    assert run_script('anagram.py', ['abc', 'ab']) == 'NO'

def test_anagram_numbers():
    assert run_script('anagram.py', ['123', '321']) == 'YES'

# 15. metro
def test_metro_basic():
    inp = ['3', '0 10', '5 15', '12 20', '7']
    assert run_script('metro.py', inp) == '2'

def test_metro_boundary_entry():
    inp = ['1', '5 10', '5']
    assert run_script('metro.py', inp) == '1'

def test_metro_boundary_exit():
    inp = ['1', '5 10', '10']
    assert run_script('metro.py', inp) == '1'

def test_metro_none():
    inp = ['1', '5 10', '20']
    assert run_script('metro.py', inp) == '0'

def test_metro_all():
    inp = ['2', '0 10', '0 10', '5']
    assert run_script('metro.py', inp) == '2'

# 16. minion_game
def test_minion_game_banana():
    assert run_script('minion_game.py', ['BANANA']) == 'Стюарт 12'

def test_minion_game_vowel_only():
    out = run_script('minion_game.py', ['AEIOU'])
    assert 'Кевин' in out

def test_minion_game_consonant_only():
    out = run_script('minion_game.py', ['BCD'])
    assert 'Стюарт' in out

def test_minion_game_single_vowel():
    out = run_script('minion_game.py', ['A'])
    assert 'Кевин 1' in out

def test_minion_game_single_consonant():
    out = run_script('minion_game.py', ['B'])
    assert 'Стюарт 1' in out

# 17. is_leap
test_data_leap = [
    ('2000', 'True'),
    ('1900', 'False'),
    ('2400', 'True'),
    ('1800', 'False'),
    ('2100', 'False'),
    ('2024', 'True'),
    ('2023', 'False'),
    ('2016', 'True'),
    ('2200', 'False'),
    ('2500', 'False'),
]

@pytest.mark.parametrize("input_data, expected", test_data_leap)
def test_is_leap(input_data, expected):
    assert run_script('is_leap.py', [input_data]) == expected

# 18. happiness
def test_happiness_example():
    inp = ['3 2', '1 5 3', '3 1', '5 7']
    assert run_script('happiness.py', inp) == '1'

def test_happiness_all_like():
    inp = ['3 3', '1 2 3', '1 2 3', '4 5 6']
    assert run_script('happiness.py', inp) == '3'

def test_happiness_all_dislike():
    inp = ['3 3', '1 2 3', '4 5 6', '1 2 3']
    assert run_script('happiness.py', inp) == '-3'

def test_happiness_neutral():
    inp = ['2 2', '7 8', '1 2', '3 4']
    assert run_script('happiness.py', inp) == '0'

def test_happiness_mixed():
    inp = ['4 2', '1 2 3 4', '1 3', '2 4']
    assert run_script('happiness.py', inp) == '0'

# 19. pirate_ship
def test_pirate_ship_basic():
    inp = ['10 2', 'gold 5 100', 'silver 5 50']
    out = run_script('pirate_ship.py', inp).split('\n')
    assert len(out) == 2
    assert out == ['gold 5 100', 'silver 5 50']

def test_pirate_ship_fraction():
    inp = ['5 1', 'gold 10 100']
    out = run_script('pirate_ship.py', inp).split('\n')
    assert len(out) == 1
    parts = out[0].split()
    assert parts[0] == 'gold'
    assert abs(float(parts[1]) - 5.0) < 0.01
    assert abs(float(parts[2]) - 50.0) < 0.01

def test_pirate_ship_multiple():
    inp = ['10 3', 'a 2 10', 'b 3 30', 'c 5 40']
    out = run_script('pirate_ship.py', inp).split('\n')
    assert out == ['c 5 40', 'b 3 30', 'a 2 10']
def test_pirate_ship_sort_by_total_cost():
    inp = ['11 2', 'gold 1 100', 'silver 10 500']
    out = run_script('pirate_ship.py', inp).split('\n')
    assert out == ['silver 10 500', 'gold 1 100']

# 20. matrix_mult
def test_matrix_mult_identity():
    inp = ['2', '1 0', '0 1', '1 0', '0 1']
    out = run_script('matrix_mult.py', inp).split('\n')
    assert out == ['1 0', '0 1']
def test_matrix_mult_simple():
    inp = ['2', '1 2', '3 4', '5 6', '7 8']
    out = run_script('matrix_mult.py', inp).split('\n')
    assert out == ['19 22', '43 50']
def test_matrix_mult_zeros():
    inp = ['2', '0 0', '0 0', '1 2', '3 4']
    out = run_script('matrix_mult.py', inp).split('\n')
    assert out == ['0 0', '0 0']
def test_matrix_mult_3x3():
    inp = ['3', '1 0 0', '0 1 0', '0 0 1', '1 2 3', '4 5 6', '7 8 9']
    out = run_script('matrix_mult.py', inp).split('\n')
    assert out == ['1 2 3', '4 5 6', '7 8 9']
def test_matrix_mult_negatives():
    inp = ['2', '-1 0', '0 -1', '1 2', '3 4']
    out = run_script('matrix_mult.py', inp).split('\n')
    assert out == ['-1 -2', '-3 -4']

