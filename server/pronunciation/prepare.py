"""Makes the small model out of the published one: numbers of the large layers take 16 bits in memory instead of 32.

Not 8 bits: that saves another 0.3 GB, but then the answer depends on the processor. AVX2 and AVX-512 differed by up
to 4 points for one sound, enough to turn a word red. With 16 bits they agree to 0.001, as the published model does.

python prepare.py FOLDER: reads the files of the model there, leaves small.pt.
"""

import sys
import warnings

import torch
from torch.nn.utils import parametrize
from transformers import AutoModelForCTC

warnings.filterwarnings("ignore")
folder = sys.argv[1]
model = AutoModelForCTC.from_pretrained(folder).eval()
for part in model.modules():
    if parametrize.is_parametrized(part):
        parametrize.remove_parametrizations(part, "weight")
        # What is left of the old form of the layer cannot be saved.
        part._load_state_dict_pre_hooks.clear()
        part._state_dict_hooks.clear()
model = torch.ao.quantization.quantize_dynamic(model, {torch.nn.Linear}, dtype=torch.float16)
torch.save(model, f"{folder}/small.pt")
