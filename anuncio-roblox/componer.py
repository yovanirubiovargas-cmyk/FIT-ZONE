"""Compone las miniaturas del anuncio (1920x1080) a partir de las capturas de Roblox Studio."""
from PIL import Image, ImageDraw, ImageFont, ImageEnhance, ImageFilter
import os

BASE = os.path.dirname(os.path.abspath(__file__))
CAP = os.path.join(BASE, "capturas")
OUT = os.path.join(BASE, "final")
os.makedirs(OUT, exist_ok=True)
FONT = r"C:\Windows\Fonts\ariblk.ttf"
W, H = 1920, 1080


def fit(path, xshift=0.0):
    im = Image.open(path).convert("RGB")
    w, h = im.size
    cw = int(h * 16 / 9)
    left = max(0, min(w - cw, (w - cw) // 2 + int(xshift * w)))
    im = im.crop((left, 0, left + cw, h)).resize((W, H), Image.LANCZOS)
    im = ImageEnhance.Color(im).enhance(1.18)
    im = ImageEnhance.Contrast(im).enhance(1.06)
    return im.filter(ImageFilter.UnsharpMask(radius=2, percent=70, threshold=2))


def text(im, s, cx, cy, size, fill, stroke=(20, 20, 30), sw=None, maxw=1800, rot=0):
    font = ImageFont.truetype(FONT, size)
    d = ImageDraw.Draw(im)
    while d.textlength(s, font=font) > maxw:
        size -= 4
        font = ImageFont.truetype(FONT, size)
    sw = sw or max(6, size // 9)
    tw = int(d.textlength(s, font=font)) + sw * 4 + 40
    th = size + sw * 4 + 60
    layer = Image.new("RGBA", (tw, th), (0, 0, 0, 0))
    ld = ImageDraw.Draw(layer)
    # sombra
    ld.text((tw // 2 + 6, th // 2 + 10), s, font=font, anchor="mm", fill=(0, 0, 0, 150),
            stroke_width=sw, stroke_fill=(0, 0, 0, 150))
    layer = layer.filter(ImageFilter.GaussianBlur(4))
    ld = ImageDraw.Draw(layer)
    ld.text((tw // 2, th // 2), s, font=font, anchor="mm", fill=fill, stroke_width=sw, stroke_fill=stroke)
    if rot:
        layer = layer.rotate(rot, resample=Image.BICUBIC, expand=True)
    im.paste(layer, (int(cx - layer.width / 2), int(cy - layer.height / 2)), layer)


def badge(im, s, cx, cy, h, bg, fg=(255, 255, 255), rot=-3, maxw=1500):
    font_size = int(h * 0.52)
    font = ImageFont.truetype(FONT, font_size)
    d = ImageDraw.Draw(im)
    while d.textlength(s, font=font) > maxw - h:
        font_size -= 3
        font = ImageFont.truetype(FONT, font_size)
    w = int(d.textlength(s, font=font)) + h
    pad = 30
    layer = Image.new("RGBA", (w + pad * 2, h + pad * 2), (0, 0, 0, 0))
    ld = ImageDraw.Draw(layer)
    ld.rounded_rectangle((pad + 4, pad + 10, pad + w + 4, pad + h + 10), radius=h // 2, fill=(0, 0, 0, 120))
    layer = layer.filter(ImageFilter.GaussianBlur(5))
    ld = ImageDraw.Draw(layer)
    ld.rounded_rectangle((pad, pad, pad + w, pad + h), radius=h // 2, fill=bg, outline=(255, 255, 255), width=8)
    ld.text((pad + w // 2, pad + h // 2), s, font=font, anchor="mm", fill=fg,
            stroke_width=max(4, font_size // 12), stroke_fill=(20, 20, 30))
    layer = layer.rotate(rot, resample=Image.BICUBIC, expand=True)
    im.paste(layer, (int(cx - layer.width / 2), int(cy - layer.height / 2)), layer)


def tug_bar(im, cx, cy, w, h, frac):
    """Barra estilo 'pelea de clics': azul (tú) contra rojo (animal)."""
    pad = 30
    layer = Image.new("RGBA", (w + pad * 2, h + pad * 2), (0, 0, 0, 0))
    d = ImageDraw.Draw(layer)
    d.rounded_rectangle((pad, pad, pad + w, pad + h), radius=h // 2, fill=(215, 45, 60), outline=(255, 255, 255), width=8)
    split = pad + int(w * frac)
    d.rounded_rectangle((pad, pad, split, pad + h), radius=h // 2, fill=(70, 150, 255))
    d.rectangle((split - 6, pad - 14, split + 6, pad + h + 14), fill=(255, 255, 255))
    d.rounded_rectangle((pad, pad, pad + w, pad + h), radius=h // 2, outline=(255, 255, 255), width=8)
    f = ImageFont.truetype(FONT, int(h * 0.55))
    d.text((pad + 40, pad + h // 2), "TÚ", font=f, anchor="lm", fill="white", stroke_width=5, stroke_fill=(20, 20, 30))
    d.text((pad + w - 40, pad + h // 2), "ANIMAL", font=f, anchor="rm", fill="white", stroke_width=5, stroke_fill=(20, 20, 30))
    im.paste(layer, (int(cx - layer.width / 2), int(cy - layer.height / 2)), layer)


YELLOW = (255, 225, 60)
WHITE = (255, 255, 255)

# 1. Lanzar la red al león legendario
im = fit(os.path.join(CAP, "escena1.jpg"))
text(im, "¡LANZA LA RED!", 960, 120, 150, YELLOW)
badge(im, "¡ATRAPA ANIMALES LEGENDARIOS!", 960, 985, 120, (230, 60, 60))
im.save(os.path.join(OUT, "anuncio_1_lanza_la_red.png"))

# 2. Pelea de clics
im = fit(os.path.join(CAP, "escena2.jpg"), xshift=0.02)
text(im, "¡PELEA DE CLICS!", 960, 115, 150, WHITE, stroke=(150, 20, 30))
tug_bar(im, 960, 990, 1100, 90, 0.62)
im.save(os.path.join(OUT, "anuncio_2_pelea_de_clics.png"))

# 3. Colección (Galaxia)
im = fit(os.path.join(CAP, "escena3.jpg"))
text(im, "¡137 ANIMALES!", 960, 115, 150, YELLOW, stroke=(50, 10, 110))
badge(im, "¡COLECCIÓNALOS TODOS!", 960, 985, 120, (150, 70, 240))
im.save(os.path.join(OUT, "anuncio_3_coleccion.png"))

# 4. Océano / mundos
im = fit(os.path.join(CAP, "escena4.jpg"))
text(im, "¡15 MUNDOS!", 1330, 135, 130, YELLOW, stroke=(10, 50, 120), rot=4)
badge(im, "¡HASTA x120.000 DE SUERTE!", 960, 985, 120, (20, 150, 230))
im.save(os.path.join(OUT, "anuncio_4_mundos.png"))

# 5. Granja
im = fit(os.path.join(CAP, "escena5.jpg"))
text(im, "¡ARMA TU GRANJA!", 960, 110, 140, WHITE, stroke=(20, 100, 30))
badge(im, "¡GANA DINERO CON TUS ANIMALES!", 960, 990, 115, (60, 170, 60))
im.save(os.path.join(OUT, "anuncio_5_granja.png"))

print("listo:", sorted(os.listdir(OUT)))
