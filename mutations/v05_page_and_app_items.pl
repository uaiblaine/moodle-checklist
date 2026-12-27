my $old = <<'OLD';
            if (!$item->is_shown($this->groupings)) {
                continue;
            }
            $disabled = false;
OLD
chop $old;
my $new = <<'NEW';
            if ($item->hidden) {
                continue;
            }
            $disabled = false;
NEW
chop $new;
s/\Q$old\E/$new/ or die "V05 did not match";
