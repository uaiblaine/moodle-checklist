my $old = <<'OLD';
                if (!$item->is_shown($groupings)) {
                    continue;
                }

OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "R11 did not match";
