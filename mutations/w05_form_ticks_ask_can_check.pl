my $old = <<'OLD';
                if (!$this->can_check_item($item)) {
                    continue;
                }
OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "W05 did not match";
