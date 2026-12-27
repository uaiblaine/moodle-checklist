my $old = <<'OLD';
{{ CONTENT_OTHERDATA.items['<% itemid %>'].comment.text }}
OLD
chop $old;
my $new = <<'NEW';
<% text %>
NEW
chop $new;
s/\Q$old\E/$new/ or die "H did not match";
