my $old = <<'OLD';
                $kept->teachertimestamp = $check->teachertimestamp;

OLD
chop $old;
my $new = <<'NEW';

NEW
chop $new;
s/\Q$old\E/$new/ or die "J04 did not match";
