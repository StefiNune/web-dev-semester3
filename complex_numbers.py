import math


class Complex:
    def __init__(self, real, imaginary):
        self.real, self.imaginary = real, imaginary

    def __add__(self, no):
        return Complex(self.real + no.real, self.imaginary + no.imaginary)

    def __sub__(self, no):
        return Complex(self.real - no.real, self.imaginary - no.imaginary)

    def __mul__(self, no):
        return Complex(self.real * no.real - self.imaginary * no.imaginary,
                       self.real * no.imaginary + self.imaginary * no.real)

    def __truediv__(self, no):
        denominator = no.real ** 2 + no.imaginary ** 2
        return Complex((self.real * no.real + self.imaginary * no.imaginary) / denominator,
                       (self.imaginary * no.real - self.real * no.imaginary) / denominator)

    def mod(self):
        return Complex(math.hypot(self.real, self.imaginary), 0)

    def __str__(self):
        real = 0.0 if round(self.real, 2) == 0 else self.real
        imaginary = 0.0 if round(self.imaginary, 2) == 0 else self.imaginary
        return f'{real:.2f}{imaginary:+.2f}i'


if __name__ == '__main__':
    x = Complex(*map(float, input().split()))
    y = Complex(*map(float, input().split()))
    print(*map(str, [x + y, x - y, x * y, x / y, x.mod(), y.mod()]), sep='\n')

